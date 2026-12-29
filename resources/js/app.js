import Alpine from 'alpinejs';
import consultation, { toothView } from './consultation';
import prescriptionEditor from './prescription-editor';

const token = () => document.querySelector('meta[name="csrf-token"]').content;

/** Sends JSON and returns the parsed reply; throws an Error with a readable message on failure. */
export async function api(url, { method = 'GET', body, background = false } = {}) {
    let response;
    try {
        response = await fetch(url, {
            method,
            headers: {
                Accept: 'application/json',
                'X-CSRF-TOKEN': token(),
                ...(body ? { 'Content-Type': 'application/json' } : {}),
                ...(background ? { 'X-Background': '1' } : {}),
            },
            body: body ? JSON.stringify(body) : undefined,
        });
    } catch {
        throw new Error('No connection to the server. Check the network and try again.');
    }
    const data = await response.json().catch(() => ({}));
    if (response.status === 401 || response.status === 419) {
        window.location.assign('/login');
        throw new Error('Your session has ended. Sign in again.');
    }
    if (!response.ok) {
        throw new Error(data.errors ? Object.values(data.errors).flat().join(' ') : data.message || 'Something went wrong. Try again.');
    }
    return data;
}

const pageData = (id) => JSON.parse(document.getElementById(id).textContent);
const debounce = (callback, wait = 300) => {
    let timer;
    return function (...args) {
        clearTimeout(timer);
        timer = setTimeout(() => callback.apply(this, args), wait);
    };
};

/* Patient look-up. Navigates to the patient, or fills a hidden field when `pick` is set. */
Alpine.data('patientSearch', (url, { pick = false, visit = null, selected = null } = {}) => ({
    term: '', results: [], open: false, active: -1, selected, searched: false,
    init() {
        const run = debounce(async (term) => {
            if (term.trim().length < 2) { this.results = []; this.open = false; return; }
            try {
                const results = await api(`${url}?q=${encodeURIComponent(term)}`);
                if (term !== this.term) return;
                this.results = results; this.searched = true; this.open = true; this.active = -1;
            } catch { this.results = []; }
        }, 200);
        this.$watch('term', run);
    },
    move(step) { if (this.results.length) this.active = (this.active + step + this.results.length) % this.results.length; },
    choose(patient) {
        if (!patient) return;
        if (!pick) { window.location.assign(visit ? `${visit}?patient=${patient.id}` : patient.url); return; }
        this.selected = patient; this.open = false; this.term = '';
    },
    enter() { this.choose(this.results[this.active] ?? this.results[0]); },
}));

/* Warns about possible duplicates while a new patient is being typed in. */
Alpine.data('patientForm', (url, except = null) => ({
    matches: [], ageMode: 'age', age: '', dob: '',
    init() {
        this.age = this.$root.querySelector('[name=age]')?.dataset.value ?? '';
        this.dob = this.$root.querySelector('[name=date_of_birth]')?.dataset.value ?? '';
        this.ageMode = this.dob ? 'dob' : 'age';
    },
    get minor() {
        const years = this.ageMode === 'dob' ? (Date.now() - new Date(this.dob).getTime()) / 31557600000 : parseFloat(this.age);
        return Number.isFinite(years) && years < 18;
    },
    check: debounce(async function () {
        const form = this.$root;
        const query = new URLSearchParams({ mobile: form.mobile.value, name: form.name.value, age: this.ageMode === 'age' ? this.age : '', date_of_birth: this.ageMode === 'dob' ? this.dob : '' });
        if (except) query.set('except', except);
        if (form.mobile.value.length < 10 && form.name.value.length < 3) { this.matches = []; return; }
        try { this.matches = await api(`${url}?${query}`); } catch { this.matches = []; }
    }, 400),
}));

Alpine.data('appointmentForm', (url, { date, time, duration, except, wait = false }) => ({
    date, time, duration, slots: [], loading: false, error: '', ready: false,
    init() { if (!wait) this.load(); this.$watch('date', () => { this.time = ''; this.load(); }); },
    async load() {
        if (!this.date) return;
        this.loading = true; this.error = '';
        try { this.slots = await api(`${url}?date=${this.date}${except ? `&except=${except}` : ''}`); } catch (error) { this.error = error.message; }
        this.loading = false; this.ready = true;
    },
    treatment(event) { const minutes = event.target.selectedOptions[0]?.dataset.minutes; if (minutes) this.duration = Number(minutes); },
    label(value) { const [h, m] = value.split(':').map(Number); return `${h % 12 || 12}:${String(m).padStart(2, '0')} ${h < 12 ? 'AM' : 'PM'}`; },
}));

/* Tags. Names found in the library are sent by id, so alerts and allergy checks work the same however they were entered. */
const deniesAny = (tag) => /^none( known)?$/i.test(tag);
Alpine.data('tagInput', (value, library = [], chosen = []) => ({
    tags: [...chosen], text: '',
    init() { this.text = value; this.add(); },
    known(tag) { return library.find((entry) => entry.name.toLowerCase() === tag.toLowerCase()); },
    get ids() { return this.tags.map((tag) => this.known(tag)?.id).filter(Boolean); },
    get other() { return this.tags.filter((tag) => !this.known(tag)).join(', '); },
    include(tag) {
        const name = this.known(tag)?.name ?? tag;
        if (this.tags.some((other) => other.toLowerCase() === name.toLowerCase())) return;
        // "None" and a real entry cannot both be true.
        this.tags = deniesAny(name) ? [name] : [...this.tags.filter((other) => !deniesAny(other)), name];
    },
    add() {
        this.text.split(/[,;\n]/).map((tag) => tag.trim()).filter(Boolean).forEach((tag) => this.include(tag));
        this.text = '';
    },
    remove(tag) { this.tags = this.tags.filter((other) => other !== tag); },
    toggle(tag) { if (this.tags.includes(tag)) this.remove(tag); else this.include(tag); },
}));

/* Adds a treatment or medicine to the catalog, then tells the page about it. */
Alpine.data('quickAdd', (library, url) => ({
    library, busy: false, error: '', form: { name: '', price: '', strength: '', allergy_keywords: '' },
    async save() {
        this.busy = true; this.error = '';
        try {
            const entry = await api(url, { method: 'POST', body: this.form });
            window.dispatchEvent(new CustomEvent('library-added', { detail: { library, entry } }));
            this.form = { name: '', price: '', strength: '', allergy_keywords: '' };
            this.$root.close();
        } catch (error) { this.error = error.message; }
        this.busy = false;
    },
}));

const paise = (value) => Math.round((parseFloat(value) || 0) * 100);
export const rupees = (value) => `₹${(value / 100).toLocaleString('en-IN', { minimumFractionDigits: value % 100 ? 2 : 0, maximumFractionDigits: 2 })}`;
Alpine.data('invoiceForm', () => ({
    fee: '0', treatments: [], selected: [], catalogue: [], lines: [], discount: '', paid: '', method: 'cash', follow: false,
    init() {
        Object.assign(this, pageData('invoice-data'));
        // Until someone changes it, the amount paid stays equal to the total.
        this.$watch('total', () => this.payInFull());
        this.$watch('follow', () => this.payInFull());
        this.payInFull();
    },
    payInFull() { if (this.follow) this.paid = (this.total / 100).toFixed(2).replace('.00', ''); },
    get subtotal() {
        return paise(this.fee) + this.treatments.filter((t) => this.selected.includes(String(t.id))).reduce((sum, t) => sum + paise(t.charges), 0)
            + this.lines.reduce((sum, line) => sum + this.lineTotal(line), 0);
    },
    lineTotal(line) { return paise(line.amount) * (parseInt(line.quantity, 10) || 0); },
    addItem() { this.lines.push({ name: '', treatment_id: null, quantity: 1, amount: '' }); },
    /** A name from the price list brings its price and is matched to what the doctor records; anything else is an extra charge. */
    match(line) {
        const treatment = this.catalogue.find((t) => t.name.toLowerCase() === line.name.trim().toLowerCase());
        if (treatment && line.treatment_id !== treatment.id) line.amount = treatment.price;
        line.treatment_id = treatment?.id ?? null;
    },
    addTreatment({ library, entry }) {
        if (library !== 'treatments') return;
        this.catalogue.push(entry);
        this.lines.push({ name: entry.name, treatment_id: entry.id, quantity: 1, amount: entry.price });
    },
    get total() { return Math.max(0, this.subtotal - paise(this.discount)); },
    get balance() { return this.total - paise(this.paid); },
    rupees, paise,
}));

Alpine.data('prescriptionTemplates', () => Object.defineProperties({
    editing: null, name: '', advice: '',
    edit(template) {
        this.editing = template ?? { id: null };
        this.name = template?.name ?? '';
        this.advice = template?.clinical_advice ?? '';
        this.items = (template?.items ?? []).map((item) => ({ ...item, label: this.medicineLabel(item.medicine_id) }));
        this.$refs.dialog.showModal();
    },
    changed() {},
}, Object.getOwnPropertyDescriptors(prescriptionEditor(pageData('template-data')))));

Alpine.data('patientChart', () => { const state = pageData('patient-chart'); return { state, selected: [], showPrimary: state.showPrimary, ...toothView }; });
Alpine.data('consultation', () => consultation(pageData('consultation-data'), api, prescriptionEditor));

/* Hover read-out for charts. */
Alpine.data('chart', () => ({
    tip: null,
    show(event, label, value) {
        const box = this.$root.getBoundingClientRect();
        const mark = event.currentTarget.getBoundingClientRect();
        this.tip = { label, value, x: Math.min(Math.max(mark.left - box.left + mark.width / 2, 60), box.width - 60), y: mark.top - box.top };
    },
}));

window.Alpine = Alpine;
Alpine.start();

/* A new treatment joins every treatment list on the page and is chosen in the one being used. */
window.addEventListener('library-added', ({ detail: { library, entry } }) => {
    if (library !== 'treatments') return;
    document.querySelectorAll('select[data-treatments]').forEach((select) => {
        const option = new Option(entry.name, entry.id);
        option.dataset.minutes = entry.duration_minutes;
        select.add(option);
        if (select.offsetParent) { select.value = String(entry.id); select.dispatchEvent(new Event('change', { bubbles: true })); }
    });
});

/* Dialogs */
document.addEventListener('click', (event) => {
    const opener = event.target.closest('[data-open]');
    if (opener) document.getElementById(opener.dataset.open)?.showModal();
    if (event.target.closest('[data-close]')) event.target.closest('dialog')?.close();
    const printer = event.target.closest('[data-print]');
    if (printer) window.print();
});

/* A field that needs attention inside a closed section would otherwise block saving without a visible reason. */
document.addEventListener('invalid', (event) => { const section = event.target.closest('details'); if (section) section.open = true; }, true);

/* Confirmation, and protection against double submission. Forms that open a new tab stay usable. */
document.addEventListener('submit', (event) => {
    const form = event.target;
    if (form.dataset.confirm && !window.confirm(form.dataset.confirm)) { event.preventDefault(); return; }
    if (form.target === '_blank' || form.method === 'dialog') return;
    setTimeout(() => { if (!event.defaultPrevented) form.querySelectorAll('button[type=submit], button:not([type])').forEach((button) => { button.disabled = true; }); });
});
window.addEventListener('pageshow', (event) => { if (event.persisted) window.location.reload(); });
document.addEventListener('change', (event) => { if (event.target.matches('[data-submit]')) event.target.form.requestSubmit(); });

/* The dot in the header. */
function connection(online) {
    const status = document.getElementById('live-status');
    if (!status) return;
    const dot = document.createElement('i');
    dot.className = `size-2 rounded-full ${online ? 'bg-emerald-500' : 'bg-red-700'}`;
    const text = document.createElement('span');
    text.className = online ? 'sr-only sm:not-sr-only' : '';
    text.textContent = online ? 'Connected to server' : 'Offline';
    status.replaceChildren(dot, text);
}

/* Live regions: refetch every few seconds so reception and doctor see the same queue. */
document.querySelectorAll('[data-live]').forEach((region) => {
    let last = region.innerHTML.trim();
    const refresh = async () => {
        if (document.hidden || document.querySelector('dialog[open]') || (region.contains(document.activeElement) && document.activeElement.matches('input, select, textarea'))) return;
        try {
            const response = await fetch(region.dataset.live, { headers: { 'X-Background': '1', Accept: 'text/html' }, redirect: 'manual' });
            if (response.type === 'opaqueredirect' || response.status === 401) { window.location.assign('/login'); return; }
            if (!response.ok) throw new Error();
            const html = (await response.text()).trim();
            if (html !== last && !document.querySelector('dialog[open]')) { region.innerHTML = html; last = html; }
            connection(true);
        } catch {
            connection(false);
        }
    };
    setInterval(refresh, 8000);
    document.addEventListener('visibilitychange', refresh);
});

/* Pages that do not refresh themselves still show whether this device is connected. */
connection(navigator.onLine);
['online', 'offline'].forEach((name) => window.addEventListener(name, () => connection(name === 'online')));

/* Lists that narrow down while typing. Only the named region is replaced, so the cursor stays in the search box. */
document.querySelectorAll('form[data-filter]').forEach((form) => {
    const run = debounce(async () => {
        const query = new URLSearchParams([...new FormData(form)].filter(([, value]) => value !== ''));
        const url = `${window.location.pathname}${query.size ? `?${query}` : ''}`;
        const term = form.elements.q.value;
        try {
            const response = await fetch(url, { headers: { 'X-Background': '1', Accept: 'text/html' }, redirect: 'manual' });
            if (response.type === 'opaqueredirect') { window.location.assign('/login'); return; }
            const fresh = new DOMParser().parseFromString(await response.text(), 'text/html').getElementById(form.dataset.filter);
            if (!fresh || term !== form.elements.q.value) return;
            document.getElementById(form.dataset.filter).replaceWith(document.adoptNode(fresh));
            history.replaceState(null, '', url);
        } catch { connection(false); }
    }, 250);
    form.elements.q.addEventListener('input', run);
});

/* Choosing a patient for a visit shows their file beside the list first. */
document.addEventListener('click', async (event) => {
    const pick = event.target.closest('a[data-preview]');
    if (!pick || event.ctrlKey || event.metaKey || event.shiftKey) return;
    event.preventDefault();
    document.querySelectorAll('.pick-on').forEach((other) => other.classList.remove('pick-on'));
    pick.classList.add('pick-on');
    try {
        const response = await fetch(pick.dataset.preview, { headers: { 'X-Background': '1' }, redirect: 'manual' });
        if (!response.ok) throw new Error();
        const html = await response.text();
        if (!pick.classList.contains('pick-on')) return;
        const panel = document.getElementById('visit-preview');
        panel.innerHTML = html;
        if (window.innerWidth < 1024) panel.scrollIntoView({ behavior: 'smooth', block: 'start' });
    } catch { window.location.assign(pick.href); }
});

/* Idle sign-out: warn one minute before the server ends the session. */
const idle = document.getElementById('idle-dialog');
if (idle) {
    const limit = Number(idle.dataset.minutes) * 60000;
    let touched = Date.now();
    let pinged = Date.now();
    const touch = () => {
        if (idle.open) return;
        touched = Date.now();
        // Typing in a long form is activity the server cannot see, so tell it now and then.
        // The short wait leaves it out when the same click submits a form, which is activity itself.
        if (touched - pinged > 60000) { pinged = touched; setTimeout(() => api('/ping', { method: 'POST' }).catch(() => {}), 1500); }
    };
    ['pointerdown', 'keydown', 'scroll', 'pointermove'].forEach((name) => document.addEventListener(name, touch, { passive: true, capture: true }));
    idle.querySelector('[data-stay]').addEventListener('click', () => { idle.close(); touched = 0; pinged = 0; touch(); });
    idle.addEventListener('cancel', (event) => event.preventDefault());
    setInterval(() => {
        const left = limit - (Date.now() - touched);
        if (left <= 0) window.location.assign('/login');
        else if (left <= 60000) {
            if (!idle.open) idle.showModal();
            idle.querySelector('[data-seconds]').textContent = Math.ceil(left / 1000);
        }
    }, 1000);
}
