# User manual

Works in a current Chrome, Edge, Safari or Firefox on a computer or tablet. Sign in with your own account; never share one, because every action is recorded against it. You are signed out after 15 minutes without activity (the administrator can change this).

## Reception

### A patient arrives: New visit

A visit has six steps, shown across the top. Reception does the first two; the doctor does the rest. A doctor working alone can do all six.

1. **Registration**. Press **Start a visit** (or **New visit**) and answer "Is this an existing patient?"
   - **Yes**: choose a patient from the list, or search by name, mobile or patient ID. Their file opens beside the list. Enter today's vitals, choose the visit type and complaint, and press **Continue to billing**.
   - **No**: enter full name, age (or birth date), gender and mobile number. For a child, use the parent's number. Address is optional. A parent or guardian is required for anyone under 18. Under medical conditions, sensitivity and allergies, press a quick-add button or type and press Enter: **the prescription warning depends on the allergies**. Press **None known** when the patient has none. Write blood pressure as 120/80. Blood group, email and emergency contact are under **More details**. Read out the privacy notice, tick the agreement, and press **Register and continue**.
   - If a yellow notice says the person may already be registered, open that profile. Only tick "This is a different person" when it is, such as a family member on the same phone.
2. **Payment & billing**. The consultation fee is filled in. Press **Add item** and choose a treatment from the price list, or type anything else, with a quantity and rate. Treatments chosen from the list are matched to what the doctor records at this visit, so they are not charged twice. **Amount paid now** starts as the full amount: change it, or press **Pay later**, if the patient has not paid. Then press **Save bill**, or **Bill later, send to doctor**. For a doctor the button is **Continue to consultation**.

The patient is in today's queue as soon as step 1 is saved. For a booked patient you can also press **Check in** beside the appointment.

### Taking a later payment

Open the patient's file. Under **Visit & treatment history**, press **Record payment** beside the bill that is due.

### Appointments

- **Calendar > Book appointment**, or **Book appointment** in the patient's file. Only free times can be chosen; two people cannot be given the same time.
- Use **Day**, **Week** and **Month**, and filter by follow-ups, new patients, repeat patients or treatment. Open an appointment to see its details, start the visit, change it, cancel it, or book again after a cancelled or missed one. The bar on each day shows how busy it is. Press **+** on a day to book on it.
- **Change** moves an appointment, cancels it with a reason, or marks **Did not come**.

### Follow-ups

**Follow-ups** lists today, tomorrow, upcoming, overdue and unfinished treatments. **Contact** shows the phone number and a ready WhatsApp message; press **Save contact** to record the outcome. **Book** turns the follow-up into an appointment. **Update** moves it to another date.

### Billing

1. When the doctor finishes, **Create bill** appears beside the patient in the queue.
2. Check the consultation fee, tick the treatments to bill, use **Add item** for anything else, and enter a discount with a reason if needed.
3. Enter what is paid now, which may be nothing or part, choose Cash, UPI, Card or Bank Transfer, and press **Save bill** (or **Generate invoice** from the patient's file).
4. Take the rest later on the same invoice with **Record payment**. Each payment has its own **Receipt**.

A wrong payment or invoice can only be reversed by an administrator, who gives a reason. The number stays on record.

## Doctor

**Today** shows the queue, appointments, scheduled treatments, overdue follow-ups and pending sessions, and refreshes by itself. In a patient's file, **Consultations & treatment** shows the dental chart; click a tooth for its record. Press **Start consultation**, or **Start a visit** to register someone yourself.

Everything saves as you go; wait for **All changes saved** before closing the page. The patient's allergies, vital signs and medicines stay beside every step.

3. **Consultation**. Everything is on one page. Tap or type the complaint, tap the teeth involved, and mark their condition. **Numbers only** swaps the drawing for a compact row of numbers. Then add findings, diagnosis and treatment. With no tooth selected, a diagnosis is general. At least one diagnosis is required to save the visit; for a check-up, choose **No Abnormality Detected** or **Post-treatment Review**. Type a diagnosis that is not listed and press Enter to add it. Treatments are added as **Done today** unless you choose another status; one that needs several sittings is added as in progress. **Record session** notes what was done. The treatment plan is printed on the prescription.
4. **Prescription**. Choose or type a medicine; its usual dose is filled in. **Check it**, press **Add to prescription**, or use one of your templates. If an allergy matches, you must review the warning. Common drug families are checked too: an NSAID allergy also warns for ketorolac. The absence of a warning is not a safety check. If a medicine or treatment is missing, press **Add a medicine that is not listed** or **Add new treatment**. Give a new medicine its allergy keywords, or only its own name is compared with the patient's allergies.
5. **Save & print**. Read the preview, set when the next visit is due, tick that you approve, and press **Save visit**. Then print the prescription and bill anything still open.
6. **Follow-up**. Book the next visit now, or finish. If you do not book, the due date stays on the follow-up list.

After completion the consultation is locked. Use **Add addendum** for a correction, or **Revise** on the prescription. The earlier version stays on record and can still be reprinted.

**Patient history** shows earlier visits. **Full history** on the profile is the complete timeline.

Under **Catalog** you keep the lists of diagnoses, medicines, conditions, quick options and prescription templates. Press **Active** to switch an entry off: this hides it from new records without changing old ones.

## Administrator

Users, Clinic settings, Audit log and Backups are in the menu under your initials.

| Screen | Use |
|---|---|
| **Patients** | Register a patient and correct their details. Booking, visits and billing need the reception or doctor account. |
| **Reports** | Charts, and ten detailed reports. Choose dates, then export to Excel or PDF. |
| **Catalog** | Treatment prices, and all the lists above. A new price does not alter existing treatments or invoices. |
| **Users** | Add people, reset passwords, switch off leavers. A new person must choose their own password at first sign-in. |
| **Clinic settings** | Details and logo for printing, booking hours and printed hours, charges, numbering, privacy notice, sign-out time, WhatsApp. |
| **Audit log** | Who did what and when. Filter by person, action, date or patient ID. |
| **Backups** | Back up now, download, restore. See [Backup and restore](BACKUP_AND_RESTORE.md). |

You also void payments and cancel invoices (from the invoice), and archive patient profiles. Clinical records are not open to you.

## Common questions

| | |
|---|---|
| "No active doctor account exists" | The administrator must add the doctor under Users. |
| No times are offered | The clinic is closed that day, or the day is full. Check hours in Clinic settings. |
| "Page expired" | You were signed out for inactivity. Sign in and repeat the last step. |
| "Not saved" on the consultation | The connection dropped. Press **Try again** before leaving the page. |
| Forgotten password | Ask the administrator. If it is the administrator's own, see [Deployment](DEPLOYMENT.md). |

## Deleting

- **Catalog entries**: **Delete** works only while an entry has never been used. Otherwise press **Active** to switch it off; existing records keep it.
- **Patients**: the administrator can delete a profile registered by mistake, with **Delete this patient** in the patient file. Once there is a visit, appointment, follow-up or bill, the profile can only be archived.
