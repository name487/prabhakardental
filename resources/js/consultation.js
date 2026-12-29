const addDays = (date, days) => { const next = new Date(`${date}T12:00:00`); next.setDate(next.getDate() + days); return next.toISOString().slice(0, 10); };

/** What each tooth on a dental chart shows. Shared by the consultation and the patient file. */
export const toothView = {
    toggleTooth(tooth) { this.selected = this.selected.includes(tooth) ? this.selected.filter((t) => t !== tooth) : [...this.selected, tooth]; },
    toothColor(tooth) { return this.state.teeth[tooth]?.color ?? '#ffffff'; },
    toothSymbol(tooth) { const mark = this.state.teeth[tooth]?.symbol; return mark && mark !== 'H' ? mark : ''; },
    toothTreatments(tooth) { return this.state.treatments.filter((t) => t.teeth.includes(tooth)); },
    toothStatus(tooth) {
        const statuses = this.toothTreatments(tooth).map((t) => t.status);
        return ['in_progress', 'planned', 'recommended', 'completed'].find((s) => statuses.includes(s)) ?? null;
    },
    toothTitle(tooth) {
        const parts = [`Tooth ${tooth}`];
        if (this.state.teeth[tooth]) parts.push(this.state.teeth[tooth].condition);
        (this.state.toothDiagnoses[tooth] ?? []).forEach((d) => parts.push(d.name));
        this.toothTreatments(tooth).forEach((t) => parts.push(`${t.name}: ${t.status_label}`));
        return parts.join(' · ');
    },
};

export default (cfg, api, prescriptionEditor) => {
    const editor = Object.getOwnPropertyDescriptors(prescriptionEditor(cfg));

    const component = {
        cfg, state: cfg.state,
        tab: ['chart', 'prescription', 'finish', 'followup', 'history'].includes(location.hash.slice(1)) ? location.hash.slice(1) : 'chart',
        selected: [], showPrimary: cfg.showPrimary, surfaces: [],
        diagnosisTerm: '', treatmentTerm: '', fullChart: true, treatmentStatus: 'completed',
        picking: false, pick: { medicine: null, dosage: '', frequency: '', duration: '', food_timing: '' },
        details: { ...cfg.state.details }, advice: '', special: '', acknowledged: false,
        busy: 0, error: '', saveState: 'saved', reviewed: false, session: null, showClosed: false,
        queue: Promise.resolve(), timers: {}, pending: {},

        init() {
            this.loadPrescription();
            this.$watch('tab', (tab) => history.replaceState(null, '', `#${tab}`));
            window.addEventListener('hashchange', () => { const tab = location.hash.slice(1); if (tab) this.tab = tab; });
            window.addEventListener('beforeunload', (event) => { if (this.saveState !== 'saved') event.preventDefault(); });
        },
        loadPrescription() {
            const rx = this.state.prescription;
            this.items = (rx?.items ?? []).map((item) => ({ ...item }));
            this.advice = rx?.clinical_advice ?? '';
            this.special = rx?.special_instructions ?? '';
            this.acknowledged = rx?.allergy_acknowledged ?? false;
        },
        get step() { return { chart: 3, prescription: 4, finish: 5, followup: 6 }[this.tab] ?? 0; },
        go(tab) { this.tab = tab; window.scrollTo({ top: 0 }); },
        /** What the paper shows: the draft while editing, the approved prescription afterwards. */
        get printed() { return this.state.draft ? this.items : (this.state.prescriptions[0]?.items ?? []); },
        get canPrescribe() { return this.state.draft || this.state.prescription !== null; },

        /** Requests run one at a time so a slow reply can never overwrite a newer one. */
        send(method, path, body) {
            this.busy++;
            this.error = '';
            const run = this.queue.then(() => api(`${cfg.base}/${path}`, { method, body })).then((data) => { this.state = data.state; return data; });
            this.queue = run.catch(() => {});
            return run.catch((error) => { this.error = error.message; return null; }).finally(() => { this.busy--; });
        },
        autosave(key, save) {
            this.saveState = 'saving';
            clearTimeout(this.timers[key]);
            this.pending[key] = save;
            this.timers[key] = setTimeout(() => this.flush(key), 700);
        },
        async flush(only = null) {
            const keys = only ? [only] : Object.keys(this.pending);
            let ok = true;
            for (const key of keys) {
                const save = this.pending[key];
                if (!save) continue;
                clearTimeout(this.timers[key]);
                delete this.pending[key];
                if (!(await save())) { this.pending[key] ??= save; ok = false; }
            }
            this.saveState = !ok ? 'failed' : Object.keys(this.pending).length ? 'saving' : 'saved';
            return ok;
        },
        saveDetails() { this.autosave('details', () => this.send('PUT', 'details', this.details)); },
        changed() {
            this.autosave('prescription', () => this.send('PUT', 'prescription', {
                items: this.items, clinical_advice: this.advice, special_instructions: this.special,
                follow_up_date: this.state.draft ? this.details.follow_up_date : this.state.prescription?.follow_up_date, allergy_acknowledged: this.acknowledged,
            }));
        },
        append(target, key, text) {
            const value = target === null ? this[key] : target[key];
            const lines = (value || '').split('\n').filter(Boolean);
            const next = lines.includes(text) ? lines.filter((line) => line !== text) : [...lines, text];
            if (target === null) this[key] = next.join('\n'); else target[key] = next.join('\n');
        },
        has(value, text) { return (value || '').split('\n').includes(text); },

        /* Tooth chart */
        toggleGroup(teeth) { this.selected = teeth.every((t) => this.selected.includes(t)) ? this.selected.filter((t) => !teeth.includes(t)) : [...new Set([...this.selected, ...teeth])]; },
        ...toothView,
        get teethLabel() { return this.selected.length ? [...this.selected].sort((a, b) => a - b).join(', ') : ''; },
        toggleSurface(code) { this.surfaces = this.surfaces.includes(code) ? this.surfaces.filter((s) => s !== code) : [...this.surfaces, code]; },
        async markTeeth(condition) {
            if (await this.send('POST', 'teeth', { teeth: this.selected, tooth_condition_id: condition.id, surfaces: this.surfaces })) this.surfaces = [];
        },

        treatmentAdded({ library, entry }) {
            if (library !== 'treatments') return;
            this.cfg.treatments.push(entry);
            this.treatmentTerm = entry.name;
        },

        /* Diagnoses */
        grouped(list, term) {
            const needle = term.trim().toLowerCase();
            const groups = {};
            list.filter((row) => !needle || `${row.name} ${row.category}`.toLowerCase().includes(needle)).forEach((row) => (groups[row.category || 'Other'] ??= []).push(row));
            return Object.entries(groups);
        },
        diagnosisRows(diagnosis) {
            const teeth = this.selected.length ? this.selected : [null];
            return teeth.map((tooth) => this.state.diagnoses.find((d) => d.name === diagnosis.name && d.tooth === tooth)).filter(Boolean);
        },
        diagnosisOn(diagnosis) { return this.diagnosisRows(diagnosis).length === (this.selected.length || 1); },
        async toggleDiagnosis(diagnosis) {
            if (this.diagnosisOn(diagnosis)) { for (const row of this.diagnosisRows(diagnosis)) await this.send('DELETE', `diagnoses/${row.id}`); }
            else await this.send('POST', 'diagnoses', { diagnosis_ids: [diagnosis.id], teeth: this.selected });
        },
        get newDiagnosis() {
            const term = this.diagnosisTerm.trim().toLowerCase();
            return term !== '' && !cfg.diagnoses.some((d) => d.name.toLowerCase() === term);
        },
        /** Enter picks the diagnosis with that name, or adds a new one to the library. */
        async addCustomDiagnosis() {
            const name = this.diagnosisTerm.trim();
            if (!name || this.busy) return;
            const listed = cfg.diagnoses.find((d) => d.name.toLowerCase() === name.toLowerCase());
            if (listed) { if (!this.diagnosisOn(listed)) await this.toggleDiagnosis(listed); this.diagnosisTerm = ''; return; }
            const data = await this.send('POST', 'diagnoses/custom', { name, teeth: this.selected });
            if (!data) return;
            if (!cfg.diagnoses.some((d) => d.id === data.diagnosis.id)) this.cfg.diagnoses.push(data.diagnosis);
            this.diagnosisTerm = '';
        },

        /* Treatments */
        addTreatment(treatment) {
            // Work that takes several sittings is not finished on the first day.
            const status = this.treatmentStatus === 'completed' && treatment.default_sessions > 1 ? 'in_progress' : this.treatmentStatus;
            return this.send('POST', 'treatments', { treatment_ids: [treatment.id], teeth: this.selected, status, treatment_date: cfg.today });
        },
        patchTreatment(treatment, changes) { return this.send('PATCH', `treatments/${treatment.id}`, changes); },
        get visibleTreatments() { return this.state.treatments.filter((t) => t.current || this.showClosed || !['completed', 'cancelled'].includes(t.status)); },
        openSession(treatment) { this.session = { treatment, performed_on: cfg.today, notes: '', next_session_date: '' }; this.$refs.session.showModal(); },
        async saveSession() {
            const { treatment, performed_on, notes, next_session_date } = this.session;
            this.$refs.session.close();
            await this.send('POST', `treatments/${treatment.id}/sessions`, { performed_on, notes, next_session_date: next_session_date || null });
        },
        get openTotal() { return this.state.treatments.filter((t) => !['cancelled', 'recommended'].includes(t.status) && !t.billed).reduce((sum, t) => sum + Math.round(parseFloat(t.charges) * 100), 0) / 100; },

        /* Prescription */
        /** What Enter picks: a name that starts with the typed text comes before one that only contains it. */
        get firstMedicine() {
            const term = this.medicineTerm.trim().toLowerCase();
            const matches = term ? this.medicineGroups.flatMap(([, list]) => list) : [];
            return matches.find((m) => m.label.toLowerCase().startsWith(term)) ?? matches[0] ?? null;
        },
        get otherAdvice() { return (this.advice || '').split('\n').filter((line) => line && !(cfg.options.advice ?? []).includes(line)); },
        /** Choosing a medicine fills in its usual dose, ready to adjust before adding. */
        choosePick(medicine) {
            this.pick = { medicine, dosage: medicine.dosage ?? '', frequency: medicine.frequency ?? '', duration: medicine.duration ?? '', food_timing: medicine.food_timing ?? '' };
            this.medicineTerm = medicine.label;
            this.picking = false;
        },
        addPick() {
            const { medicine, ...choice } = this.pick;
            if (!medicine) return;
            const existing = this.items.find((item) => item.medicine_id === medicine.id);
            if (existing) Object.assign(existing, choice); else this.addMedicine(medicine, choice);
            this.pick = { medicine: null, dosage: '', frequency: '', duration: '', food_timing: '' };
            this.medicineTerm = '';
            this.error = '';
            this.changed();
        },
        applyTemplate(event) {
            const template = cfg.templates.find((t) => t.id === Number(event.target.value));
            event.target.value = '';
            if (!template) return;
            template.items.forEach((item) => {
                const medicine = cfg.medicines.find((m) => m.id === item.medicine_id);
                if (medicine && !this.hasMedicine(medicine.id)) this.addMedicine(medicine, { ...item, label: medicine.label });
            });
            if (template.clinical_advice && !this.has(this.advice, template.clinical_advice)) this.append(null, 'advice', template.clinical_advice);
            this.changed();
        },

        /* Finish */
        followUp(days) { this.details.follow_up_date = days === null ? '' : addDays(cfg.today, days); this.saveDetails(); },
        /** A medicine typed in but never added would otherwise be missing from the prescription without anyone noticing. */
        medicineLeftOut() {
            if (!this.pick.medicine) return false;
            this.error = `${this.pick.medicine.label} has not been added. Press "Add to prescription", or clear the medicine box.`;
            this.go('prescription');
            return true;
        },
        diagnosisMissing() {
            if (!this.state.draft || this.state.diagnoses.length) return false;
            this.error = this.diagnosisTerm.trim() ? 'Press Enter in the diagnosis box to add what you typed.' : 'Add a diagnosis before continuing.';
            this.go('chart');
            return true;
        },
        async complete() {
            if (this.diagnosisMissing() || this.medicineLeftOut()) return;
            if (!(await this.flush())) return;
            // Reloading brings in the follow-up and billing choices that exist only once the visit is saved.
            if (await this.send('POST', 'complete', { reviewed: this.reviewed })) { this.saveState = 'saved'; window.location.reload(); }
        },
        async approveRevision(event) {
            event.preventDefault();
            const form = event.target;
            if (await this.flush()) form.submit();
        },
        date(value) { return value ? new Date(`${value}T12:00:00`).toLocaleDateString('en-IN', { day: '2-digit', month: 'short', year: 'numeric' }) : ''; },
        money(value) { return `₹${Number(value).toLocaleString('en-IN')}`; },
    };

    // Descriptors, not spread, so the editor's getters stay live.
    return Object.defineProperties(component, editor);
};
