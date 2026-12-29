<?php

namespace Database\Seeders;

use App\Models\Diagnosis;
use App\Models\LookupOption;
use App\Models\MedicalCondition;
use App\Models\Medicine;
use App\Models\MessageTemplate;
use App\Models\ToothCondition;
use App\Models\Treatment;
use Illuminate\Database\Seeder;

/**
 * Starter lists. DatabaseSeeder runs this on a new installation only.
 * Prices start at zero because every clinic sets its own.
 */
class LibrarySeeder extends Seeder
{
    public function run(): void
    {
        $this->diagnoses();
        $this->treatments();
        $this->medicines();
        $this->conditions();
        $this->toothConditions();
        $this->options();

        MessageTemplate::firstOrCreate(['name' => 'Follow-up reminder'], [
            'purpose' => 'follow_up', 'language' => 'en', 'is_active' => true,
            'body' => 'Dear [Patient Name], this is a reminder from [Clinic Name] regarding your dental follow-up appointment on [Date]. Please contact us if you need to reschedule.',
        ]);
        MessageTemplate::firstOrCreate(['name' => 'Appointment reminder'], [
            'purpose' => 'appointment', 'language' => 'en', 'is_active' => true,
            'body' => 'Dear [Patient Name], your appointment at [Clinic Name] is on [Date] at [Time]. Please call [Clinic Phone] if you need to reschedule.',
        ]);
    }

    private function diagnoses(): void
    {
        $groups = [
            'Caries & Pulp' => ['Dental Caries', 'Toothache', 'Pulpitis', 'Irreversible Pulpitis', 'Root Infection', 'Periapical Abscess', 'Tooth Sensitivity'],
            'Gum & Periodontal' => ['Gingivitis', 'Periodontitis'],
            'Tooth Structure' => ['Tooth Fracture', 'Dental Attrition', 'Dental Erosion', 'Missing Tooth'],
            'Alignment & Eruption' => ['Impacted Tooth', 'Malocclusion'],
            'Soft Tissue' => ['Oral Ulcers'],
            'General' => ['No Abnormality Detected', 'Post-treatment Review'],
        ];
        foreach ($groups as $category => $names) {
            foreach ($names as $name) {
                Diagnosis::firstOrCreate(['name' => $name], ['category' => $category, 'is_active' => true]);
            }
        }
    }

    private function treatments(): void
    {
        // name, category, per tooth, sessions, minutes, colour
        $rows = [
            ['Root Canal Treatment (RCT)', 'Endodontic', true, 3, 45, '#b45309'],
            ['Dental Filling', 'Restorative', true, 1, 30, '#1d4ed8'],
            ['Tooth Extraction', 'Oral Surgery', true, 1, 30, '#b91c1c'],
            ['Surgical Extraction', 'Oral Surgery', true, 1, 60, '#991b1b'],
            ['Scaling and Polishing', 'Preventive', false, 1, 30, '#0f766e'],
            ['Crown Placement', 'Prosthodontic', true, 2, 45, '#7e22ce'],
            ['Dental Bridge', 'Prosthodontic', false, 3, 60, '#6d28d9'],
            ['Dental Implant', 'Implant', true, 4, 90, '#be185d'],
            ['Denture', 'Prosthodontic', false, 4, 45, '#4338ca'],
            ['Teeth Whitening', 'Cosmetic', false, 1, 60, '#0369a1'],
            ['Gum Treatment', 'Periodontal', false, 2, 45, '#15803d'],
            ['Orthodontic Treatment', 'Orthodontic', false, 18, 30, '#a16207'],
            ['Other Procedures', 'Other', false, 1, 30, '#475569'],
        ];
        foreach ($rows as [$name, $category, $perTooth, $sessions, $minutes, $color]) {
            Treatment::firstOrCreate(['name' => $name], [
                'category' => $category, 'per_tooth' => $perTooth, 'default_sessions' => $sessions,
                'duration_minutes' => $minutes, 'color' => $color, 'price' => 0, 'is_active' => true,
            ]);
        }
    }

    private function medicines(): void
    {
        // name, strength, form, category, dosage, frequency, duration, food, instructions, allergy keywords
        $rows = [
            ['Amoxicillin', '500 mg', 'Capsule', 'Antibiotic', '1 capsule', 'Three times a day (1-1-1)', '5 days', 'after', 'Complete the full course', 'penicillin, amoxicillin'],
            ['Amoxicillin + Clavulanic Acid', '625 mg', 'Tablet', 'Antibiotic', '1 tablet', 'Twice a day (1-0-1)', '5 days', 'after', 'Complete the full course', 'penicillin, amoxicillin'],
            ['Metronidazole', '400 mg', 'Tablet', 'Antibiotic', '1 tablet', 'Three times a day (1-1-1)', '5 days', 'after', 'Avoid alcohol during and for 3 days after', 'metronidazole'],
            ['Azithromycin', '500 mg', 'Tablet', 'Antibiotic', '1 tablet', 'Once a day (1-0-0)', '3 days', 'after', 'Complete the full course', 'macrolide, azithromycin, erythromycin'],
            ['Clindamycin', '300 mg', 'Capsule', 'Antibiotic', '1 capsule', 'Three times a day (1-1-1)', '5 days', 'after', 'Take with a full glass of water', 'clindamycin'],
            ['Ibuprofen', '400 mg', 'Tablet', 'Pain relief', '1 tablet', 'Three times a day (1-1-1)', '3 days', 'after', null, 'nsaid, ibuprofen, aspirin'],
            ['Paracetamol', '650 mg', 'Tablet', 'Pain relief', '1 tablet', 'Three times a day (1-1-1)', '3 days', 'after', 'Do not take with other paracetamol products', 'paracetamol'],
            ['Aceclofenac + Paracetamol', '100 mg + 325 mg', 'Tablet', 'Pain relief', '1 tablet', 'Twice a day (1-0-1)', '3 days', 'after', null, 'nsaid, aceclofenac, diclofenac, aspirin, paracetamol'],
            ['Diclofenac', '50 mg', 'Tablet', 'Pain relief', '1 tablet', 'Twice a day (1-0-1)', '3 days', 'after', null, 'nsaid, diclofenac, aspirin'],
            ['Pantoprazole', '40 mg', 'Tablet', 'Antacid', '1 tablet', 'Once a day (1-0-0)', '5 days', 'before', '30 minutes before breakfast', 'pantoprazole'],
            ['Chlorhexidine Gluconate', '0.2%', 'Mouthwash', 'Oral care', '10 ml', 'Twice a day (1-0-1)', '7 days', 'after', 'Rinse for 30 seconds and spit out', 'chlorhexidine'],
            ['Choline Salicylate', '8.7%', 'Oral gel', 'Oral care', 'Apply thin layer', 'Three times a day (1-1-1)', '5 days', 'any', 'Apply gently to the ulcer', 'aspirin, salicylate'],
            ['Potassium Nitrate', '5%', 'Toothpaste', 'Oral care', 'Pea-sized amount', 'Twice a day (1-0-1)', '1 month', 'any', 'Brush gently', null],
        ];
        foreach ($rows as [$name, $strength, $form, $category, $dosage, $frequency, $duration, $food, $instructions, $allergies]) {
            Medicine::firstOrCreate(compact('name', 'strength', 'form'), [
                'category' => $category, 'dosage' => $dosage, 'frequency' => $frequency, 'duration' => $duration,
                'food_timing' => $food, 'instructions' => $instructions, 'allergy_keywords' => $allergies, 'is_active' => true,
            ]);
        }
    }

    private function conditions(): void
    {
        $rows = [
            'condition' => ['Diabetes' => true, 'Hypertension' => true, 'Heart Conditions' => true, 'Asthma' => true, 'Thyroid Disorders' => false, 'Bleeding Disorders' => true, 'Kidney Disease' => true, 'Liver Disease' => true, 'Epilepsy' => true, 'Pregnancy' => true, 'Taking blood thinners' => true, 'Tobacco use' => false],
            'allergy' => ['Penicillin' => true, 'Sulfa drugs' => true, 'Aspirin' => true, 'NSAIDs' => true, 'Local anaesthetic' => true, 'Latex' => true, 'Iodine' => true, 'Metronidazole' => true],
        ];
        foreach ($rows as $type => $names) {
            $order = 0;
            foreach ($names as $name => $alert) {
                MedicalCondition::firstOrCreate(compact('name', 'type'), ['is_alert' => $alert, 'sort_order' => $order += 10, 'is_active' => true]);
            }
        }
    }

    private function toothConditions(): void
    {
        $rows = [
            ['Healthy', 'H', '#ffffff'], ['Caries', 'C', '#f87171'], ['Filled', 'F', '#60a5fa'], ['Root canal treated', 'R', '#fbbf24'],
            ['Crown', 'Cr', '#c084fc'], ['Bridge', 'Br', '#a5b4fc'], ['Implant', 'Im', '#f9a8d4'], ['Missing', 'X', '#cbd5e1'],
            ['Fractured', 'Fr', '#fb923c'], ['Impacted', 'Ip', '#5eead4'], ['Mobile', 'M', '#fde047'], ['Root stump', 'Rs', '#d6a77a'],
        ];
        foreach ($rows as $index => [$name, $symbol, $color]) {
            ToothCondition::firstOrCreate(compact('name'), ['symbol' => $symbol, 'color' => $color, 'sort_order' => ($index + 1) * 10, 'is_active' => true]);
        }
    }

    private function options(): void
    {
        $groups = [
            'complaint' => ['Tooth pain', 'Swelling', 'Bleeding gums', 'Sensitivity to hot or cold', 'Broken tooth', 'Loose tooth', 'Bad breath', 'Mouth ulcer', 'Missing teeth', 'Crooked teeth', 'Routine check-up', 'Cleaning', 'Discoloured teeth'],
            'finding' => ['Tender on percussion', 'Deep caries', 'Swelling present', 'Pus discharge', 'Bleeding on probing', 'Calculus present', 'Tooth mobility', 'Good oral hygiene', 'Poor oral hygiene', 'X-ray advised'],
            'dosage' => ['1 tablet', '2 tablets', 'Half tablet', '1 capsule', '5 ml', '10 ml', 'Apply thin layer', 'Pea-sized amount'],
            'frequency' => ['Once a day (1-0-0)', 'At bedtime (0-0-1)', 'Twice a day (1-0-1)', 'Three times a day (1-1-1)', 'Four times a day', 'Only when needed for pain', 'Every 6 hours', 'SOS (only if needed)', 'Apply 3 times a day', 'Rinse twice a day'],
            'duration' => ['1 day', '3 days', '5 days', '7 days', '10 days', '14 days', '15 days', '1 month'],
            'instruction' => ['Complete the full course', 'Take with a full glass of water', 'Do not take on an empty stomach', 'Rinse for 30 seconds and spit out', 'Avoid alcohol during and for 3 days after', 'Stop and call us if you get a rash'],
            'advice' => ['Warm salt-water rinses 3 times a day', 'Soft diet for 24 hours', 'Avoid hot food and drinks today', 'Do not chew on the treated side', 'Do not rinse or spit for 24 hours', 'Brush twice a day with fluoride toothpaste', 'Floss daily', 'Avoid smoking and tobacco', 'Reduce sugary food and drinks', 'Call the clinic if pain or swelling increases', 'Do not eat or drink for 1 hour', 'Apply an ice pack on the cheek, 10 minutes at a time', 'Avoid hot food and drinks for 24 hours', 'Complete the full antibiotic course', 'Use a soft brush on the treated area', 'Call the clinic if bleeding does not stop in 1 hour'],
            'cancel_reason' => ['Patient request', 'Patient unwell', 'Doctor unavailable', 'Booked by mistake'],
            'contact_outcome' => ['Confirmed', 'No answer', 'Will call back', 'Asked to reschedule', 'Declined', 'Wrong number', 'Message sent'],
        ];
        foreach ($groups as $group => $values) {
            foreach ($values as $index => $value) {
                LookupOption::firstOrCreate(compact('group', 'value'), ['sort_order' => ($index + 1) * 10, 'is_active' => true]);
            }
        }
    }
}
