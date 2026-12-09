import Alpine from 'alpinejs';
import { Html5Qrcode } from 'html5-qrcode';

window.Alpine = Alpine;

const DB_NAME = 'woven_tls_offline_v1';
const STORE_QUEUE = 'inspection_queue';
const STORE_CACHE = 'bootstrap_cache';

function openDb() {
    return new Promise((resolve, reject) => {
        const req = indexedDB.open(DB_NAME, 1);
        req.onupgradeneeded = (e) => {
            const db = e.target.result;
            if (!db.objectStoreNames.contains(STORE_QUEUE)) {
                db.createObjectStore(STORE_QUEUE, { keyPath: 'client_uuid' });
            }
            if (!db.objectStoreNames.contains(STORE_CACHE)) {
                db.createObjectStore(STORE_CACHE, { keyPath: 'key' });
            }
        };
        req.onsuccess = () => resolve(req.result);
        req.onerror = () => reject(req.error);
    });
}

async function idbGetAll(storeName) {
    const db = await openDb();
    return new Promise((resolve, reject) => {
        const tx = db.transaction(storeName, 'readonly');
        const req = tx.objectStore(storeName).getAll();
        req.onsuccess = () => resolve(req.result || []);
        req.onerror = () => reject(req.error);
    });
}

async function idbPut(storeName, value) {
    const db = await openDb();
    return new Promise((resolve, reject) => {
        const tx = db.transaction(storeName, 'readwrite');
        tx.objectStore(storeName).put(value);
        tx.oncomplete = () => resolve();
        tx.onerror = () => reject(tx.error);
    });
}

async function idbDelete(storeName, key) {
    const db = await openDb();
    return new Promise((resolve, reject) => {
        const tx = db.transaction(storeName, 'readwrite');
        tx.objectStore(storeName).delete(key);
        tx.oncomplete = () => resolve();
        tx.onerror = () => reject(tx.error);
    });
}

function generateUuid() {
    if (crypto && crypto.randomUUID) return crypto.randomUUID();
    return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, (c) => {
        const r = (Math.random() * 16) | 0;
        const v = c === 'x' ? r : (r & 0x3) | 0x8;
        return v.toString(16);
    });
}

async function compressImage(file, maxDim = 1280, quality = 0.78) {
    return new Promise((resolve) => {
        const img = new Image();
        const url = URL.createObjectURL(file);
        img.onload = () => {
            let { width, height } = img;
            if (width > maxDim || height > maxDim) {
                const ratio = Math.min(maxDim / width, maxDim / height);
                width = Math.round(width * ratio);
                height = Math.round(height * ratio);
            }
            const canvas = document.createElement('canvas');
            canvas.width = width;
            canvas.height = height;
            canvas.getContext('2d').drawImage(img, 0, 0, width, height);
            canvas.toBlob((blob) => {
                URL.revokeObjectURL(url);
                resolve(blob || file);
            }, 'image/jpeg', quality);
        };
        img.onerror = () => {
            URL.revokeObjectURL(url);
            resolve(file);
        };
        img.src = url;
    });
}

Alpine.data('inlineQcPwa', (config) => ({
    locale: config.locale || 'en',
    csrfToken: config.csrfToken,
    online: navigator.onLine,
    syncing: false,
    scanning: false,
    qrScanner: null,

    // Cached master data
    rule: {
        sample_size: 7,
        yellow_min_defective: 1,
        red_min_defective: 2,
        critical_defect_triggers_red: true,
    },
    lines: [],
    workstations: [],
    defects: [],
    selectedLineId: null,

    // Active inspection state
    qrInput: '',
    activeWorkstation: null,
    inspectionType: 'routine',
    checkedPieces: 7,
    defectivePieces: 0,
    selectedDefects: {}, // { defect_type_id: count }
    bundleNo: '',
    notes: '',
    photoBlob: null,
    photoPreviewUrl: null,

    // Queue & feedback
    pendingQueue: [],
    lastResult: null,
    toastMessage: '',
    toastTone: 'success',
    deviceId: localStorage.getItem('tls_device_id') || (() => {
        const id = 'tab-' + Math.random().toString(36).slice(2, 10);
        localStorage.setItem('tls_device_id', id);
        return id;
    })(),

    async init() {
        if ('serviceWorker' in navigator) {
            navigator.serviceWorker.register('/pwa/sw.js').catch(() => {});
        }

        window.addEventListener('online', () => {
            this.online = true;
            this.syncPending();
        });
        window.addEventListener('offline', () => {
            this.online = false;
        });

        await this.loadBootstrap();
        await this.refreshQueue();

        if (this.online && this.pendingQueue.length > 0) {
            this.syncPending();
        }
    },

    async loadBootstrap() {
        const cached = await idbGetAll(STORE_CACHE);
        const bootstrapCache = cached.find((c) => c.key === 'bootstrap');
        if (bootstrapCache?.data) {
            this.applyBootstrap(bootstrapCache.data);
        }

        if (!this.online) return;

        try {
            const res = await fetch('/api/v1/pwa/bootstrap', {
                credentials: 'same-origin',
                headers: { Accept: 'application/json' },
            });
            if (res.ok) {
                const data = await res.json();
                this.applyBootstrap(data);
                await idbPut(STORE_CACHE, { key: 'bootstrap', data, updatedAt: Date.now() });
            }
        } catch {
            // Keep cached data seamlessly when offline
        }
    },

    applyBootstrap(data) {
        if (data.default_rule) {
            this.rule = data.default_rule;
            this.checkedPieces = this.rule.sample_size || 7;
        }
        this.lines = data.lines || [];
        this.workstations = data.workstations || [];
        this.defects = data.defects || [];
        if (!this.selectedLineId && this.lines.length > 0) {
            this.selectedLineId = this.lines[0].id;
        }
    },

    get filteredWorkstations() {
        if (!this.selectedLineId) return this.workstations;
        return this.workstations.filter((w) => Number(w.line_id) === Number(this.selectedLineId));
    },

    get hasCriticalDefect() {
        return Object.keys(this.selectedDefects).some((id) => {
            const d = this.defects.find((item) => Number(item.id) === Number(id));
            return d && d.severity === 'critical' && this.selectedDefects[id] > 0;
        });
    },

    get previewStatus() {
        if (this.rule.critical_defect_triggers_red && this.hasCriticalDefect) return 'red';
        if (this.defectivePieces >= (this.rule.red_min_defective || 2)) return 'red';
        if (this.defectivePieces >= (this.rule.yellow_min_defective || 1)) return 'yellow';
        return 'green';
    },

    selectWorkstation(ws) {
        this.activeWorkstation = ws;
        this.inspectionType = ws.current_status === 'red' ? 'reinspection' : 'routine';
        this.checkedPieces = this.rule.sample_size || 7;
        this.defectivePieces = 0;
        this.selectedDefects = {};
        this.bundleNo = '';
        this.notes = '';
        this.clearPhoto();
        this.lastResult = null;
    },

    resolveCode(codeStr = null) {
        const q = (codeStr ?? this.qrInput).trim().toUpperCase();
        if (!q) return;

        const match = this.workstations.find((w) => {
            const opMatch = w.operator && (
                w.operator.qr_token?.toUpperCase() === q ||
                w.operator.employee_code?.toUpperCase() === q
            );
            const mcMatch = w.machine && (
                w.machine.qr_token?.toUpperCase() === q ||
                w.machine.machine_code?.toUpperCase() === q
            );
            const wsMatch = w.code?.toUpperCase() === q;
            return opMatch || mcMatch || wsMatch;
        });

        if (match) {
            this.selectedLineId = match.line_id;
            this.selectWorkstation(match);
            this.qrInput = '';
            this.showToast(`Loaded ${match.code} — ${match.operator?.name || 'Unassigned'}`, 'success');
        } else {
            this.showToast(`No workstation matched code: ${q}`, 'error');
        }
    },

    async toggleScanner() {
        if (this.scanning) {
            await this.stopScanner();
            return;
        }
        this.scanning = true;
        await this.$nextTick();
        try {
            this.qrScanner = new Html5Qrcode('qr-reader');
            await this.qrScanner.start(
                { facingMode: 'environment' },
                { fps: 10, qrbox: { width: 220, height: 220 } },
                async (decodedText) => {
                    this.resolveCode(decodedText);
                    await this.stopScanner();
                },
                () => {}
            );
        } catch {
            this.scanning = false;
            this.showToast('Camera unavailable — use manual code or workstation grid.', 'error');
        }
    },

    async stopScanner() {
        if (this.qrScanner) {
            try {
                await this.qrScanner.stop();
                await this.qrScanner.clear();
            } catch {}
            this.qrScanner = null;
        }
        this.scanning = false;
    },

    setDefective(val) {
        this.defectivePieces = Math.max(0, Math.min(this.checkedPieces, val));
    },

    tapDefect(defectId) {
        const current = this.selectedDefects[defectId] || 0;
        const next = current + 1;
        this.selectedDefects = { ...this.selectedDefects, [defectId]: next };
        if (this.defectivePieces === 0) {
            this.defectivePieces = 1;
        }
    },

    removeDefect(defectId) {
        const copy = { ...this.selectedDefects };
        delete copy[defectId];
        this.selectedDefects = copy;
    },

    async handlePhotoChange(event) {
        const file = event.target.files?.[0];
        if (!file) return;
        const compressed = await compressImage(file);
        this.photoBlob = compressed;
        if (this.photoPreviewUrl) URL.revokeObjectURL(this.photoPreviewUrl);
        this.photoPreviewUrl = URL.createObjectURL(compressed);
    },

    clearPhoto() {
        if (this.photoPreviewUrl) URL.revokeObjectURL(this.photoPreviewUrl);
        this.photoPreviewUrl = null;
        this.photoBlob = null;
    },

    async submitInspection() {
        if (!this.activeWorkstation || !this.activeWorkstation.operator) {
            this.showToast('Select a workstation with an assigned operator first.', 'error');
            return;
        }

        const line = this.lines.find((l) => Number(l.id) === Number(this.activeWorkstation.line_id));
        const defectsPayload = Object.entries(this.selectedDefects)
            .filter(([, count]) => count > 0)
            .map(([defectTypeId, count]) => ({
                defect_type_id: Number(defectTypeId),
                count: Number(count),
            }));

        const payload = {
            client_uuid: generateUuid(),
            workstation_id: this.activeWorkstation.id,
            operator_id: this.activeWorkstation.operator.id,
            machine_id: this.activeWorkstation.machine?.id || null,
            order_id: line?.order_id || null,
            style_id: line?.style_id || null,
            operation_bulletin_id: this.activeWorkstation.operation?.id || null,
            inspection_type: this.inspectionType,
            checked_pieces: this.checkedPieces,
            defective_pieces: this.defectivePieces,
            defects: defectsPayload,
            bundle_no: this.bundleNo || null,
            notes: this.notes || null,
            client_created_at: new Date().toISOString(),
            device_id: this.deviceId,
        };

        // Optimistically update local workstation colour immediately
        const optimisticStatus = this.previewStatus;
        this.activeWorkstation.current_status = optimisticStatus;

        if (!this.online) {
            await idbPut(STORE_QUEUE, { ...payload, photoBlob: this.photoBlob });
            await this.refreshQueue();
            this.lastResult = { status: optimisticStatus, offline: true, id: payload.client_uuid };
            this.showToast(`Saved offline (${optimisticStatus.toUpperCase()}). Will auto-sync.`, 'success');
            this.resetFormForNext();
            return;
        }

        try {
            const res = await fetch('/api/v1/inline-inspections', {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': this.csrfToken,
                },
                body: JSON.stringify(payload),
            });

            if (!res.ok) {
                throw new Error('Server rejected payload');
            }

            const data = await res.json();
            const serverInspection = data.inspection;
            this.activeWorkstation.current_status = serverInspection.computed_status;

            if (this.photoBlob) {
                await this.uploadPhoto(serverInspection.id, this.photoBlob);
            }

            this.lastResult = {
                status: serverInspection.computed_status,
                offline: false,
                id: serverInspection.id,
                blockedReason: serverInspection.blocked_reason,
                isRepeatedRed: serverInspection.is_repeated_red,
            };

            const msg = serverInspection.blocked_reason
                ? serverInspection.blocked_reason
                : `Recorded: ${serverInspection.computed_status.toUpperCase()}`;
            this.showToast(msg, serverInspection.blocked_reason ? 'error' : 'success');
            this.resetFormForNext();
        } catch {
            // Network drop mid-submit: fall back cleanly to IndexedDB offline queue
            await idbPut(STORE_QUEUE, { ...payload, photoBlob: this.photoBlob });
            await this.refreshQueue();
            this.showToast('Connection lost — saved safely to offline queue.', 'success');
            this.resetFormForNext();
        }
    },

    async uploadPhoto(inspectionId, blob) {
        const fd = new FormData();
        fd.append('photo', blob, 'defect.jpg');
        await fetch(`/api/v1/inline-inspections/${inspectionId}/photos`, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                Accept: 'application/json',
                'X-CSRF-TOKEN': this.csrfToken,
            },
            body: fd,
        });
    },

    async refreshQueue() {
        this.pendingQueue = await idbGetAll(STORE_QUEUE);
    },

    async syncPending() {
        if (!this.online || this.syncing) return;
        await this.refreshQueue();
        if (this.pendingQueue.length === 0) return;

        this.syncing = true;
        try {
            const inspections = this.pendingQueue.map(({ photoBlob, ...item }) => item);
            const res = await fetch('/api/v1/inline-inspections/sync', {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': this.csrfToken,
                },
                body: JSON.stringify({ inspections }),
            });

            if (res.ok) {
                const data = await res.json();
                const completedIds = new Set([
                    ...(data.synced || []).map((s) => s.id),
                    ...(data.duplicates || []),
                ]);

                for (const item of this.pendingQueue) {
                    if (completedIds.has(item.client_uuid)) {
                        if (item.photoBlob) {
                            await this.uploadPhoto(item.client_uuid, item.photoBlob).catch(() => {});
                        }
                        await idbDelete(STORE_QUEUE, item.client_uuid);
                    }
                }

                await this.refreshQueue();
                await this.loadBootstrap();
                this.showToast(`Synced ${data.synced_count} inspection(s) (${data.duplicate_count} already synced).`, 'success');
            }
        } finally {
            this.syncing = false;
        }
    },

    resetFormForNext() {
        this.defectivePieces = 0;
        this.selectedDefects = {};
        this.bundleNo = '';
        this.notes = '';
        this.clearPhoto();
    },

    showToast(message, tone = 'success') {
        this.toastMessage = message;
        this.toastTone = tone;
        setTimeout(() => {
            if (this.toastMessage === message) this.toastMessage = '';
        }, 4500);
    },
}));

Alpine.start();
