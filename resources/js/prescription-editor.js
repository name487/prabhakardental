/** Medicine picking shared by the consultation screen and prescription templates. */
export default ({ medicines, options, foodTimings }) => ({
    items: [], medicineTerm: '', medicines, foodTimings,

    medicineLabel(id) { return this.medicines.find((m) => m.id === id)?.label ?? 'Removed medicine'; },
    get medicineGroups() {
        const term = this.medicineTerm.trim().toLowerCase();
        const groups = {};
        this.medicines.filter((m) => m.active !== false && (!term || `${m.label} ${m.category}`.toLowerCase().includes(term)))
            .forEach((m) => (groups[m.category || 'Other'] ??= []).push(m));
        return Object.entries(groups).sort(([a], [b]) => a.localeCompare(b));
    },
    hasMedicine(id) { return this.items.some((item) => item.medicine_id === id); },
    toggleMedicine(medicine) {
        if (this.hasMedicine(medicine.id)) this.items = this.items.filter((item) => item.medicine_id !== medicine.id);
        else this.addMedicine(medicine);
        this.changed();
    },
    addMedicine(medicine, override = {}) {
        this.items.push({
            medicine_id: medicine.id, label: medicine.label, dosage: medicine.dosage, frequency: medicine.frequency,
            duration: medicine.duration, food_timing: medicine.food_timing, instructions: medicine.instructions, ...override,
        });
    },
    /** A medicine just added to the catalog is offered and picked straight away. */
    medicineAdded({ library, entry }) {
        if (library !== 'medicines') return;
        this.medicines.push(entry);
        this.medicineTerm = '';
        this.addMedicine(entry);
        this.changed();
    },
    removeItem(index) { this.items.splice(index, 1); this.changed(); },
    /** Library choices, plus the present value when it is not one of them. */
    choices(group, current) {
        const list = [...(options[group] ?? [])];
        if (current && !list.includes(current)) list.unshift(current);
        return list;
    },
});
