import Alpine from 'alpinejs';
import Echo from 'laravel-echo';
import Pusher from 'pusher-js';

window.Alpine = Alpine;
window.Pusher = Pusher;

Alpine.data('tvLiveBoard', (config) => ({
    factoryId: config.factoryId,
    selectedLineId: config.selectedLineId,
    line: null,
    workstations: [],
    counts: { green: 0, yellow: 0, red: 0, idle: 0 },
    openAlerts: [],
    clock: '',
    connected: false,
    echo: null,
    activeChannel: null,

    async init() {
        this.updateClock();
        setInterval(() => this.updateClock(), 1000);

        if (this.selectedLineId) {
            await this.fetchSnapshot();
            this.connectReverb();
        }

        // Resilient polling fallback every 15s for factory LAN stability
        setInterval(() => {
            if (this.selectedLineId) this.fetchSnapshot();
        }, 15000);
    },

    updateClock() {
        this.clock = new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit', second: '2-digit' });
    },

    async switchLine(lineId) {
        this.disconnectChannel();
        this.selectedLineId = Number(lineId);
        await this.fetchSnapshot();
        this.connectReverb();
    },

    async fetchSnapshot() {
        if (!this.selectedLineId) return;
        try {
            const res = await fetch(`/api/v1/live-board?line_id=${this.selectedLineId}`, {
                credentials: 'same-origin',
                headers: { Accept: 'application/json' },
            });
            if (!res.ok) return;
            const data = await res.json();
            this.line = data.line;
            this.workstations = data.workstations || [];
            this.counts = data.counts || { green: 0, yellow: 0, red: 0, idle: 0 };
            this.openAlerts = data.open_alerts || [];
        } catch {}
    },

    connectReverb() {
        if (!config.reverb?.key || !this.factoryId || !this.selectedLineId) return;
        try {
            if (!this.echo) {
                this.echo = new Echo({
                    broadcaster: 'reverb',
                    key: config.reverb.key,
                    wsHost: config.reverb.host,
                    wsPort: Number(config.reverb.port || 8080),
                    wssPort: Number(config.reverb.port || 443),
                    forceTLS: config.reverb.scheme === 'https',
                    enabledTransports: ['ws', 'wss'],
                });
            }

            const channelName = `factory.${this.factoryId}.line.${this.selectedLineId}`;
            this.activeChannel = channelName;
            this.echo.private(channelName)
                .listen('.workstation.status.changed', (payload) => {
                    this.connected = true;
                    const idx = this.workstations.findIndex((w) => Number(w.id) === Number(payload.workstation_id));
                    if (idx !== -1) {
                        this.workstations[idx] = {
                            ...this.workstations[idx],
                            status: payload.status,
                            hex_color: payload.hex_color,
                            consecutive_reds: payload.consecutive_reds,
                            last_inspected_at: payload.last_inspected_at,
                            next_due_at: payload.next_due_at,
                        };
                        this.recount();
                    } else {
                        this.fetchSnapshot();
                    }
                })
                .listen('.alert.raised', (alert) => {
                    this.openAlerts = [alert, ...this.openAlerts.slice(0, 9)];
                });
        } catch {}
    },

    disconnectChannel() {
        if (this.echo && this.activeChannel) {
            this.echo.leave(this.activeChannel);
            this.activeChannel = null;
        }
    },

    recount() {
        const c = { green: 0, yellow: 0, red: 0, idle: 0 };
        for (const ws of this.workstations) {
            if (c[ws.status] !== undefined) c[ws.status]++;
        }
        this.counts = c;
    },

    toggleFullscreen() {
        if (!document.fullscreenElement) {
            document.documentElement.requestFullscreen?.();
        } else {
            document.exitFullscreen?.();
        }
    },
}));

Alpine.start();
