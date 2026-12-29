# Database schema

Defined by `database/migrations`. This reference was generated from a migrated MariaDB database; types differ slightly on PostgreSQL.

## How records are related

```mermaid
erDiagram
    patients ||--o{ medical_histories : "versions"
    patients ||--o{ vital_signs : "readings"
    patients ||--o{ consents : "gives or withdraws"
    patients ||--o{ appointments : books
    patients ||--o{ visits : attends
    appointments |o--o| visits : "checked in as"
    visits ||--o| consultations : "seen in"
    consultations ||--o{ patient_diagnoses : records
    consultations ||--o{ tooth_records : charts
    consultations ||--o{ patient_treatments : plans
    consultations ||--o{ prescriptions : "versions"
    consultations ||--o{ consultation_addenda : corrected_by
    patient_treatments ||--o{ patient_treatment_teeth : on
    patient_treatments ||--o{ treatment_sessions : "done in"
    prescriptions ||--o{ prescription_items : lists
    patients ||--o{ follow_ups : due
    patients ||--o{ invoices : billed
    invoices ||--o{ invoice_items : lists
    patient_treatments ||--o{ invoice_items : "billed as"
    invoices ||--o{ payments : "paid by"
```

## Rules the schema relies on

- **Nothing clinical is overwritten.** Medical histories, vital signs, consents, tooth records, treatment sessions, addenda and audit entries can only be added; the application refuses to change or delete them. A revised prescription is a new row, and the earlier one is marked superseded.
- **Nothing used is deleted.** Foreign keys refuse to delete a referenced row. Used library entries are switched off and patients with records are archived; only unused ones can be deleted.
- **Printed records keep their wording.** Diagnosis, medicine, treatment and price are copied onto the clinical or billing record, so later library edits do not alter history.
- **Money** is stored as exact decimals in rupees.
- **Numbers** (patient, prescription, invoice, receipt) come from `sequences`, locked while in use, so they are unique and without gaps. Yearly numbers restart on 1 April.
- **Encrypted** columns are readable only through the application with its `APP_KEY`. Names, mobile numbers and diagnosis names are not encrypted, because they must be searchable and reportable.

Laravel's own tables (`sessions`, `cache`, `jobs`, `migrations` and similar) are not listed.

## System

### `users`

| Column | Type | Null | Notes |
|---|---|---|---|
| `id` | bigint(20) unsigned |  | primary key |
| `name` | varchar(255) |  |  |
| `email` | varchar(255) |  |  |
| `email_verified_at` | timestamp | yes |  |
| `password` | varchar(255) |  |  |
| `role` | varchar(20) |  |  |
| `is_admin` | tinyint(1) |  |  |
| `is_active` | tinyint(1) |  |  |
| `must_change_password` | tinyint(1) |  |  |
| `phone` | varchar(20) | yes |  |
| `qualifications` | varchar(255) | yes |  |
| `registration_number` | varchar(255) | yes |  |
| `last_login_at` | timestamp | yes |  |
| `remember_token` | varchar(100) | yes |  |
| `created_at` | timestamp | yes |  |
| `updated_at` | timestamp | yes |  |

Unique: email

### `settings`

| Column | Type | Null | Notes |
|---|---|---|---|
| `key` | varchar(255) |  |  |
| `value` | longtext | yes |  |
| `created_at` | timestamp | yes |  |
| `updated_at` | timestamp | yes |  |

### `sequences`

| Column | Type | Null | Notes |
|---|---|---|---|
| `name` | varchar(255) |  |  |
| `value` | bigint(20) unsigned |  |  |

### `audit_logs`

| Column | Type | Null | Notes |
|---|---|---|---|
| `id` | bigint(20) unsigned |  | primary key |
| `user_id` | bigint(20) unsigned | yes | → `users` |
| `action` | varchar(50) |  |  |
| `subject_type` | varchar(60) | yes |  |
| `subject_id` | bigint(20) unsigned | yes |  |
| `patient_id` | bigint(20) unsigned | yes |  |
| `description` | varchar(255) | yes |  |
| `changes` | longtext | yes | encrypted |
| `ip_address` | varchar(45) | yes |  |
| `user_agent` | varchar(255) | yes |  |
| `created_at` | timestamp |  |  |

### `backups`

| Column | Type | Null | Notes |
|---|---|---|---|
| `id` | bigint(20) unsigned |  | primary key |
| `filename` | varchar(255) |  |  |
| `disk` | varchar(40) |  |  |
| `trigger` | varchar(20) |  |  |
| `size` | bigint(20) unsigned |  |  |
| `row_count` | int(10) unsigned |  |  |
| `checksum` | varchar(64) |  |  |
| `created_by` | bigint(20) unsigned | yes | → `users` |
| `created_at` | timestamp | yes |  |
| `updated_at` | timestamp | yes |  |

## Libraries (edited in the application)

### `diagnoses`

| Column | Type | Null | Notes |
|---|---|---|---|
| `id` | bigint(20) unsigned |  | primary key |
| `name` | varchar(255) |  |  |
| `category` | varchar(80) | yes |  |
| `description` | varchar(255) | yes |  |
| `is_active` | tinyint(1) |  |  |
| `created_at` | timestamp | yes |  |
| `updated_at` | timestamp | yes |  |

Unique: name

### `treatments`

| Column | Type | Null | Notes |
|---|---|---|---|
| `id` | bigint(20) unsigned |  | primary key |
| `name` | varchar(255) |  |  |
| `category` | varchar(80) | yes |  |
| `description` | varchar(255) | yes |  |
| `price` | decimal(10,2) |  |  |
| `per_tooth` | tinyint(1) |  |  |
| `default_sessions` | smallint(5) unsigned |  |  |
| `duration_minutes` | smallint(5) unsigned |  |  |
| `color` | varchar(7) |  |  |
| `is_active` | tinyint(1) |  |  |
| `created_at` | timestamp | yes |  |
| `updated_at` | timestamp | yes |  |

Unique: name

### `medicines`

| Column | Type | Null | Notes |
|---|---|---|---|
| `id` | bigint(20) unsigned |  | primary key |
| `name` | varchar(255) |  |  |
| `strength` | varchar(60) | yes |  |
| `form` | varchar(40) | yes |  |
| `category` | varchar(80) | yes |  |
| `dosage` | varchar(80) | yes |  |
| `frequency` | varchar(80) | yes |  |
| `duration` | varchar(80) | yes |  |
| `food_timing` | varchar(20) | yes |  |
| `instructions` | varchar(255) | yes |  |
| `allergy_keywords` | varchar(255) | yes |  |
| `is_active` | tinyint(1) |  |  |
| `created_at` | timestamp | yes |  |
| `updated_at` | timestamp | yes |  |

Unique: name + strength + form

### `medical_conditions`

| Column | Type | Null | Notes |
|---|---|---|---|
| `id` | bigint(20) unsigned |  | primary key |
| `name` | varchar(255) |  |  |
| `type` | varchar(20) |  |  |
| `is_alert` | tinyint(1) |  |  |
| `sort_order` | smallint(5) unsigned |  |  |
| `is_active` | tinyint(1) |  |  |
| `created_at` | timestamp | yes |  |
| `updated_at` | timestamp | yes |  |

Unique: name + type

### `tooth_conditions`

| Column | Type | Null | Notes |
|---|---|---|---|
| `id` | bigint(20) unsigned |  | primary key |
| `name` | varchar(255) |  |  |
| `symbol` | varchar(4) |  |  |
| `color` | varchar(7) |  |  |
| `sort_order` | smallint(5) unsigned |  |  |
| `is_active` | tinyint(1) |  |  |
| `created_at` | timestamp | yes |  |
| `updated_at` | timestamp | yes |  |

Unique: name

### `lookup_options`

| Column | Type | Null | Notes |
|---|---|---|---|
| `id` | bigint(20) unsigned |  | primary key |
| `group` | varchar(40) |  |  |
| `value` | varchar(255) |  |  |
| `sort_order` | smallint(5) unsigned |  |  |
| `is_active` | tinyint(1) |  |  |
| `created_at` | timestamp | yes |  |
| `updated_at` | timestamp | yes |  |

Unique: group + value

### `prescription_templates`

| Column | Type | Null | Notes |
|---|---|---|---|
| `id` | bigint(20) unsigned |  | primary key |
| `name` | varchar(255) |  |  |
| `clinical_advice` | varchar(255) | yes |  |
| `items` | json |  |  |
| `is_active` | tinyint(1) |  |  |
| `created_at` | timestamp | yes |  |
| `updated_at` | timestamp | yes |  |

Unique: name

### `message_templates`

| Column | Type | Null | Notes |
|---|---|---|---|
| `id` | bigint(20) unsigned |  | primary key |
| `name` | varchar(255) |  |  |
| `purpose` | varchar(30) |  |  |
| `body` | text |  |  |
| `provider_template` | varchar(255) | yes |  |
| `language` | varchar(10) |  |  |
| `is_active` | tinyint(1) |  |  |
| `created_at` | timestamp | yes |  |
| `updated_at` | timestamp | yes |  |

Unique: name

## Patients

### `patients`

| Column | Type | Null | Notes |
|---|---|---|---|
| `id` | bigint(20) unsigned |  | primary key |
| `patient_code` | varchar(30) |  |  |
| `name` | varchar(255) |  |  |
| `mobile` | varchar(20) | yes |  |
| `date_of_birth` | date |  |  |
| `dob_is_estimated` | tinyint(1) |  |  |
| `gender` | varchar(10) |  |  |
| `registered_on` | date |  |  |
| `address` | text | yes | encrypted |
| `email` | text | yes | encrypted |
| `blood_group` | varchar(5) | yes |  |
| `emergency_contact_name` | text | yes | encrypted |
| `emergency_contact_phone` | text | yes | encrypted |
| `guardian_name` | text | yes | encrypted |
| `guardian_relation` | text | yes | encrypted |
| `guardian_phone` | text | yes | encrypted |
| `archived_at` | timestamp | yes |  |
| `created_by` | bigint(20) unsigned | yes | → `users` |
| `created_at` | timestamp | yes |  |
| `updated_at` | timestamp | yes |  |

Unique: patient_code

### `medical_histories`

| Column | Type | Null | Notes |
|---|---|---|---|
| `id` | bigint(20) unsigned |  | primary key |
| `patient_id` | bigint(20) unsigned |  | → `patients` |
| `other_conditions` | text | yes | encrypted |
| `other_allergies` | text | yes | encrypted |
| `current_medicines` | text | yes | encrypted |
| `previous_medical_history` | text | yes | encrypted |
| `previous_dental_history` | text | yes | encrypted |
| `notes` | text | yes | encrypted |
| `recorded_by` | bigint(20) unsigned |  | → `users` |
| `created_at` | timestamp |  |  |
| `sensitivities` | text | yes | encrypted |
| `allergy_notes` | text | yes | encrypted |
| `sensitivity_notes` | text | yes | encrypted |

### `medical_condition_medical_history`

| Column | Type | Null | Notes |
|---|---|---|---|
| `medical_history_id` | bigint(20) unsigned |  | → `medical_histories` |
| `medical_condition_id` | bigint(20) unsigned |  | → `medical_conditions` |

### `consents`

| Column | Type | Null | Notes |
|---|---|---|---|
| `id` | bigint(20) unsigned |  | primary key |
| `patient_id` | bigint(20) unsigned |  | → `patients` |
| `purpose` | varchar(30) |  |  |
| `granted` | tinyint(1) |  |  |
| `given_by` | text |  | encrypted |
| `relationship` | varchar(40) |  |  |
| `method` | varchar(20) |  |  |
| `notice_text` | text | yes |  |
| `recorded_by` | bigint(20) unsigned |  | → `users` |
| `created_at` | timestamp |  |  |

## Appointments and visits

### `appointments`

| Column | Type | Null | Notes |
|---|---|---|---|
| `id` | bigint(20) unsigned |  | primary key |
| `patient_id` | bigint(20) unsigned |  | → `patients` |
| `doctor_id` | bigint(20) unsigned |  | → `users` |
| `starts_at` | datetime |  |  |
| `ends_at` | datetime |  |  |
| `type` | varchar(15) |  |  |
| `treatment_id` | bigint(20) unsigned | yes | → `treatments` |
| `patient_treatment_id` | bigint(20) unsigned | yes |  |
| `complaint` | varchar(255) | yes |  |
| `status` | varchar(15) |  |  |
| `cancel_reason` | varchar(255) | yes |  |
| `notes` | text | yes | encrypted |
| `created_by` | bigint(20) unsigned |  | → `users` |
| `created_at` | timestamp | yes |  |
| `updated_at` | timestamp | yes |  |

### `visits`

| Column | Type | Null | Notes |
|---|---|---|---|
| `id` | bigint(20) unsigned |  | primary key |
| `patient_id` | bigint(20) unsigned |  | → `patients` |
| `doctor_id` | bigint(20) unsigned |  | → `users` |
| `appointment_id` | bigint(20) unsigned | yes | → `appointments` |
| `visit_date` | date |  |  |
| `token_number` | smallint(5) unsigned |  |  |
| `type` | varchar(15) |  |  |
| `complaint` | varchar(255) | yes |  |
| `status` | varchar(20) |  |  |
| `checked_in_at` | datetime |  |  |
| `started_at` | datetime | yes |  |
| `completed_at` | datetime | yes |  |
| `created_by` | bigint(20) unsigned |  | → `users` |
| `created_at` | timestamp | yes |  |
| `updated_at` | timestamp | yes |  |

Unique: appointment_id; visit_date + token_number

### `vital_signs`

| Column | Type | Null | Notes |
|---|---|---|---|
| `id` | bigint(20) unsigned |  | primary key |
| `patient_id` | bigint(20) unsigned |  | → `patients` |
| `visit_id` | bigint(20) unsigned | yes | → `visits` |
| `systolic` | smallint(5) unsigned | yes |  |
| `diastolic` | smallint(5) unsigned | yes |  |
| `pulse` | smallint(5) unsigned | yes |  |
| `temperature` | decimal(4,1) | yes |  |
| `oxygen_saturation` | smallint(5) unsigned | yes |  |
| `weight` | decimal(5,1) | yes |  |
| `notes` | text | yes | encrypted |
| `recorded_by` | bigint(20) unsigned |  | → `users` |
| `created_at` | timestamp |  |  |
| `blood_sugar` | smallint(5) unsigned | yes | mg/dL |
| `height` | decimal(5,1) | yes | cm |

### `follow_ups`

| Column | Type | Null | Notes |
|---|---|---|---|
| `id` | bigint(20) unsigned |  | primary key |
| `patient_id` | bigint(20) unsigned |  | → `patients` |
| `consultation_id` | bigint(20) unsigned | yes | → `consultations` |
| `patient_treatment_id` | bigint(20) unsigned | yes | → `patient_treatments` |
| `appointment_id` | bigint(20) unsigned | yes | → `appointments` |
| `due_date` | date |  |  |
| `reason` | varchar(255) | yes |  |
| `status` | varchar(15) |  |  |
| `completed_at` | datetime | yes |  |
| `created_by` | bigint(20) unsigned |  | → `users` |
| `created_at` | timestamp | yes |  |
| `updated_at` | timestamp | yes |  |

### `contact_logs`

| Column | Type | Null | Notes |
|---|---|---|---|
| `id` | bigint(20) unsigned |  | primary key |
| `patient_id` | bigint(20) unsigned |  | → `patients` |
| `follow_up_id` | bigint(20) unsigned | yes | → `follow_ups` |
| `appointment_id` | bigint(20) unsigned | yes | → `appointments` |
| `message_template_id` | bigint(20) unsigned | yes | → `message_templates` |
| `channel` | varchar(20) |  |  |
| `outcome` | varchar(40) |  |  |
| `message` | text | yes | encrypted |
| `provider_message_id` | varchar(255) | yes |  |
| `error` | text | yes |  |
| `user_id` | bigint(20) unsigned | yes | → `users` |
| `created_at` | timestamp | yes |  |
| `updated_at` | timestamp | yes |  |

## Clinical records

### `consultations`

| Column | Type | Null | Notes |
|---|---|---|---|
| `id` | bigint(20) unsigned |  | primary key |
| `visit_id` | bigint(20) unsigned |  | → `visits` |
| `patient_id` | bigint(20) unsigned |  | → `patients` |
| `doctor_id` | bigint(20) unsigned |  | → `users` |
| `complaint` | text | yes | encrypted |
| `findings` | text | yes | encrypted |
| `notes` | text | yes | encrypted |
| `status` | varchar(15) |  |  |
| `follow_up_date` | date | yes |  |
| `follow_up_reason` | varchar(255) | yes |  |
| `completed_at` | datetime | yes |  |
| `created_at` | timestamp | yes |  |
| `updated_at` | timestamp | yes |  |
| `treatment_plan` | text | yes | encrypted |

Unique: visit_id

### `consultation_addenda`

| Column | Type | Null | Notes |
|---|---|---|---|
| `id` | bigint(20) unsigned |  | primary key |
| `consultation_id` | bigint(20) unsigned |  | → `consultations` |
| `body` | text |  | encrypted |
| `recorded_by` | bigint(20) unsigned |  | → `users` |
| `created_at` | timestamp |  |  |

### `patient_diagnoses`

| Column | Type | Null | Notes |
|---|---|---|---|
| `id` | bigint(20) unsigned |  | primary key |
| `patient_id` | bigint(20) unsigned |  | → `patients` |
| `consultation_id` | bigint(20) unsigned |  | → `consultations` |
| `diagnosis_id` | bigint(20) unsigned |  | → `diagnoses` |
| `name` | varchar(255) |  |  |
| `tooth_number` | tinyint(3) unsigned | yes |  |
| `notes` | text | yes | encrypted |
| `recorded_by` | bigint(20) unsigned |  | → `users` |
| `created_at` | timestamp | yes |  |
| `updated_at` | timestamp | yes |  |
| `deleted_at` | timestamp | yes |  |

### `tooth_records`

| Column | Type | Null | Notes |
|---|---|---|---|
| `id` | bigint(20) unsigned |  | primary key |
| `patient_id` | bigint(20) unsigned |  | → `patients` |
| `consultation_id` | bigint(20) unsigned | yes | → `consultations` |
| `tooth_number` | tinyint(3) unsigned |  |  |
| `tooth_condition_id` | bigint(20) unsigned |  | → `tooth_conditions` |
| `surfaces` | json | yes |  |
| `notes` | text | yes | encrypted |
| `recorded_by` | bigint(20) unsigned |  | → `users` |
| `created_at` | timestamp |  |  |

### `patient_treatments`

| Column | Type | Null | Notes |
|---|---|---|---|
| `id` | bigint(20) unsigned |  | primary key |
| `patient_id` | bigint(20) unsigned |  | → `patients` |
| `consultation_id` | bigint(20) unsigned | yes | → `consultations` |
| `treatment_id` | bigint(20) unsigned |  | → `treatments` |
| `name` | varchar(255) |  |  |
| `description` | text | yes | encrypted |
| `treatment_date` | date | yes |  |
| `charges` | decimal(10,2) |  |  |
| `status` | varchar(15) |  |  |
| `sessions_planned` | smallint(5) unsigned |  |  |
| `next_session_date` | date | yes |  |
| `follow_up_date` | date | yes |  |
| `completed_at` | datetime | yes |  |
| `created_by` | bigint(20) unsigned |  | → `users` |
| `created_at` | timestamp | yes |  |
| `updated_at` | timestamp | yes |  |

### `patient_treatment_teeth`

| Column | Type | Null | Notes |
|---|---|---|---|
| `id` | bigint(20) unsigned |  | primary key |
| `patient_treatment_id` | bigint(20) unsigned |  | → `patient_treatments` |
| `tooth_number` | tinyint(3) unsigned |  |  |

Unique: patient_treatment_id + tooth_number

### `treatment_sessions`

| Column | Type | Null | Notes |
|---|---|---|---|
| `id` | bigint(20) unsigned |  | primary key |
| `patient_treatment_id` | bigint(20) unsigned |  | → `patient_treatments` |
| `consultation_id` | bigint(20) unsigned | yes | → `consultations` |
| `session_number` | smallint(5) unsigned |  |  |
| `performed_on` | date |  |  |
| `notes` | text | yes | encrypted |
| `recorded_by` | bigint(20) unsigned |  | → `users` |
| `created_at` | timestamp |  |  |

Unique: patient_treatment_id + session_number

### `prescriptions`

| Column | Type | Null | Notes |
|---|---|---|---|
| `id` | bigint(20) unsigned |  | primary key |
| `prescription_number` | varchar(40) |  |  |
| `consultation_id` | bigint(20) unsigned |  | → `consultations` |
| `patient_id` | bigint(20) unsigned |  | → `patients` |
| `doctor_id` | bigint(20) unsigned |  | → `users` |
| `version` | smallint(5) unsigned |  |  |
| `status` | varchar(15) |  |  |
| `diagnosis_text` | text | yes | encrypted |
| `clinical_advice` | text | yes | encrypted |
| `special_instructions` | text | yes | encrypted |
| `follow_up_date` | date | yes |  |
| `revision_reason` | varchar(255) | yes |  |
| `allergy_acknowledged` | tinyint(1) |  |  |
| `approved_at` | datetime | yes |  |
| `approved_by` | bigint(20) unsigned | yes | → `users` |
| `created_at` | timestamp | yes |  |
| `updated_at` | timestamp | yes |  |
| `allergy_text` | text | yes | encrypted, as at approval |
| `treatment_text` | text | yes | encrypted, as at approval |

Unique: consultation_id + version; prescription_number

### `prescription_items`

| Column | Type | Null | Notes |
|---|---|---|---|
| `id` | bigint(20) unsigned |  | primary key |
| `prescription_id` | bigint(20) unsigned |  | → `prescriptions` |
| `medicine_id` | bigint(20) unsigned | yes | → `medicines` |
| `name` | varchar(255) |  |  |
| `strength` | varchar(60) | yes |  |
| `form` | varchar(40) | yes |  |
| `dosage` | varchar(80) | yes |  |
| `frequency` | varchar(80) | yes |  |
| `duration` | varchar(80) | yes |  |
| `food_timing` | varchar(20) | yes |  |
| `instructions` | varchar(255) | yes |  |
| `sort_order` | smallint(5) unsigned |  |  |

## Billing

### `invoices`

| Column | Type | Null | Notes |
|---|---|---|---|
| `id` | bigint(20) unsigned |  | primary key |
| `invoice_number` | varchar(40) |  |  |
| `patient_id` | bigint(20) unsigned |  | → `patients` |
| `visit_id` | bigint(20) unsigned | yes | → `visits` |
| `invoice_date` | date |  |  |
| `subtotal` | decimal(12,2) |  |  |
| `discount` | decimal(12,2) |  |  |
| `discount_reason` | varchar(255) | yes |  |
| `total` | decimal(12,2) |  |  |
| `amount_paid` | decimal(12,2) |  |  |
| `status` | varchar(15) |  |  |
| `notes` | varchar(255) | yes |  |
| `cancel_reason` | varchar(255) | yes |  |
| `created_by` | bigint(20) unsigned |  | → `users` |
| `created_at` | timestamp | yes |  |
| `updated_at` | timestamp | yes |  |

Unique: invoice_number

### `invoice_items`

| Column | Type | Null | Notes |
|---|---|---|---|
| `id` | bigint(20) unsigned |  | primary key |
| `invoice_id` | bigint(20) unsigned |  | → `invoices` |
| `type` | varchar(20) |  |  |
| `patient_treatment_id` | bigint(20) unsigned | yes | → `patient_treatments` |
| `description` | varchar(255) |  |  |
| `amount` | decimal(12,2) |  |  |
| `treatment_id` | bigint(20) unsigned | yes | → `treatments`; set when billed from the price list |

### `payments`

| Column | Type | Null | Notes |
|---|---|---|---|
| `id` | bigint(20) unsigned |  | primary key |
| `receipt_number` | varchar(40) |  |  |
| `invoice_id` | bigint(20) unsigned |  | → `invoices` |
| `patient_id` | bigint(20) unsigned |  | → `patients` |
| `amount` | decimal(12,2) |  |  |
| `method` | varchar(20) |  |  |
| `reference` | varchar(100) | yes |  |
| `paid_at` | datetime |  |  |
| `idempotency_key` | varchar(64) | yes |  |
| `received_by` | bigint(20) unsigned |  | → `users` |
| `voided_at` | datetime | yes |  |
| `void_reason` | varchar(255) | yes |  |
| `voided_by` | bigint(20) unsigned | yes | → `users` |
| `created_at` | timestamp | yes |  |
| `updated_at` | timestamp | yes |  |

Unique: idempotency_key; receipt_number
