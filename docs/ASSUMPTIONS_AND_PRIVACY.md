# Assumptions, security and privacy

## Decisions made where the brief was open

| Topic | Decision |
|---|---|
| Doctors | One active doctor account at a time. The doctor can also be given administrator access. |
| Doctor and billing | The doctor can also bill and take payments, so one person can complete a whole visit. Voiding stays with the administrator. |
| Adding while working | The doctor can add a missing treatment, with its price, or a medicine during a visit. Changing existing prices stays with the administrator. |
| Deleting | Patients with any visit, appointment, follow-up or bill can only be archived. The administrator can delete a profile that has none. The audit log keeps an encrypted note of the deletion, including the details that were on the profile. |
| Billing in advance | A price-list line billed before the consultation is matched to the treatment the doctor records at that visit. If the doctor does something else, the administrator cancels the invoice. |
| Administrator | Can register patients, including medical history and vital signs, and correct their details. Cannot open consultations or prescriptions. The audit log shows them which patient fields changed, not the content. |
| Prices | Only an administrator changes the price list. The doctor may adjust one patient's charge until it is invoiced. |
| Per-tooth treatments | Each selected tooth becomes its own treatment, so each can progress and be billed separately. |
| Age | Stored as an estimated date of birth, so it stays right in later years. |
| Mobile number | Required for every patient; a child can use a parent's number. Older profiles without one still open, and ask for it when next edited. |
| Duplicates | The same mobile, or the same name with a birth year within two years, shows a warning. Staff may still continue, since families share phones. |
| Diagnosis | Required before a visit can be saved. **No Abnormality Detected** and **Post-treatment Review** cover visits without a new problem. |
| Finished consultations | Locked. Corrections are dated addenda, or a numbered prescription revision. |
| Invoices | A treatment cannot be billed twice. Only an administrator can void a payment or cancel an invoice, with a reason. No GST is calculated. |
| Reception and prescriptions | Reception cannot print prescriptions unless an administrator allows it. |
| Time | Everything is in `Asia/Kolkata`; the financial year starts on 1 April. |
| Live updates | The queue and calendar refresh every 8 seconds. |

## Clinical safety

- The software never diagnoses or prescribes. The doctor selects everything and must approve it before anything can be printed.
- Allergy warnings compare recorded allergies with keywords on each medicine and with five common drug families (penicillins, NSAIDs, local anaesthetics, sulfa drugs, metronidazole). **No warning does not mean a medicine is safe.** Drug interactions, pregnancy, kidney disease and dose limits are not checked.
- The starter medicine list is a convenience. The doctor must review it before use.
- PDFs print English and European scripts and ₹. Hindi and other Indian scripts do not print correctly.

## Security in place

- Role checks on every page and action; sign-in slows after repeated failures; passwords are hashed.
- Automatic sign-out after inactivity (15 minutes by default). Background refresh does not count as activity.
- HTTPS enforced in the supplied deployment, encrypted sessions, and pages that browsers may not store.
- Sensitive free text and contact details are encrypted in the database; backups are fully encrypted.
- An audit log of sign-ins, record changes, printing, exports, backups and restores.

Not included: two-factor sign-in, and password reset by email (an administrator resets passwords).

## Indian data-protection law

The software gives you tools that help with the Digital Personal Data Protection Act, 2023 and its rules. **Installing it does not make the clinic compliant**, and this is not legal advice.

| Duty | Provided by the software | Still for the clinic |
|---|---|---|
| Notice and consent | Notice at registration, dated record of who agreed, guardian for under-18s | Have the notice wording, and any translations, reviewed |
| Withdrawal | Recorded on the patient profile; stops WhatsApp reminders | Decide what else must stop |
| Access and correction | **Download record (PDF)**; editable details | Answer requests in time |
| Grievances | Privacy contact shown on the notice | Name a person and respond |
| Security | See above | Server patches, disk encryption, individual accounts, device locks |
| Retention and erasure | Archiving; no automatic deletion | Set a retention period that also meets medical-record rules |
| Breach | Audit log for investigation | A plan for telling the Board and patients |

Ask your hosting provider for encryption of the server disk, because names, mobile numbers and diagnoses are stored in searchable form.
