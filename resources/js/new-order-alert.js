// The sound for a new order. The Livewire component NewOrderAlert asks the server every few
// seconds; here we compare the newest order with the last one this browser knows.
const KEY = 'pizzeria.latest-order';

let audio = null;

// Browsers allow sound only after the visitor clicked somewhere.
document.addEventListener('pointerdown', () => audio?.resume());

function ring() {
    audio ??= new AudioContext();
    audio.resume().then(() => {
        [0, 0.3, 0.6].forEach((delay) => {
            const tone = audio.createOscillator();
            const volume = audio.createGain();
            tone.frequency.value = 880;
            volume.gain.value = 0.3;
            tone.connect(volume).connect(audio.destination);
            tone.start(audio.currentTime + delay);
            tone.stop(audio.currentTime + delay + 0.15);
        });
    });
}

// localStorage is shared by all tabs and stays between pages: several open tabs ring once, and an
// order that comes in while a page loads is not missed.
export function isNewOrder(latestId, storage = localStorage) {
    const known = storage.getItem(KEY);
    storage.setItem(KEY, String(latestId));

    // Nothing stored: the first visit with this browser, the orders are not news.
    return known !== null && latestId > Number(known);
}

export default () => ({
    init() {
        this.update();
        this.$wire.$watch('latestId', () => this.update());
        this.$wire.$watch('pending', () => this.update());
    },

    update() {
        this.$store.newOrders.pending = this.$wire.pending;

        if (isNewOrder(this.$wire.latestId)) {
            ring();
        }
    },
});
