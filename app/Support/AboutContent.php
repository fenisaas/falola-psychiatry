<?php

namespace App\Support;

final class AboutContent extends CmsPageContent
{
    public const SLUG = 'about';

    public const TITLE = 'About the Practice';

    public const SECTIONS = [
        'introduction' => ['Page Introduction', 'file', 'Update the opening text and photograph for the About page.'],
        'biography' => ['Professional Biography', 'person', 'Review the physician biography and professional portrait.'],
        'education' => ['Education and Training', 'layers', 'Manage the documented education and training entries.'],
        'clinical' => ['Clinical Experience', 'clipboard', 'Update the description of Dr. Falola’s clinical experience.'],
        'research' => ['Academic and Research Work', 'file', 'Update the description of Dr. Falola’s academic and research work.'],
        'publications' => ['Publications', 'external', 'Manage the publications introduction and external links.'],
        'recognition' => ['Appointments and Recognition', 'star', 'Edit professional recognition and the appointments accordion.'],
        'appointment' => ['Appointment Call to Action', 'calendar', 'Manage the appointment and contact panel at the end of the page.'],
    ];

    public const PARAGRAPH_STYLES = ['plain' => 'Regular', 'emphasis' => 'Emphasis', 'strong' => 'Strong'];

    public const LINK_STYLES = ['outline' => 'Outlined button', 'text' => 'Text link'];

    public function approved(): array
    {
        return [
            'introduction' => [
                'heading' => 'Dr. Michael Falola, M.D., M.P.H.',
                'description' => 'A psychiatrist and academic professional with documented clinical, educational, and research experience.',
                'image' => $this->image('images/about/dr-falola-candid.jpg', 'Dr. Michael Falola seated indoors.'),
                'position_x' => 50,
                'position_y' => 39,
                'primary_label' => 'Book an Appointment',
                'secondary_label' => 'Explore Our Services',
                'secondary_route' => 'services.index',
            ],
            'biography' => [
                'heading' => 'Professional Biography',
                'image' => $this->image('images/about/dr-falola-professional.jpg', 'Professional portrait of Dr. Michael Falola.'),
                'paragraphs' => [
                    ['text' => 'Dr. Michael Falola is a psychiatrist and academic professional with clinical, educational, and research experience. He completed his psychiatry residency at the University of Alabama at Birmingham in 2018.', 'style' => 'plain'],
                    ['text' => 'His published professional history includes adult psychiatry, emergency room psychiatry, telepsychiatry, academic psychiatry, and clinical research appointments. He has also served as a Principal and Sub-investigator at UAB and Tilda Research.', 'style' => 'plain'],
                ],
            ],
            'education' => [
                'heading' => 'Education and Training',
                'entries' => [
                    ['title' => 'Psychiatry Residency', 'institution' => 'University of Alabama at Birmingham', 'dates' => 'Completed in 2018'],
                ],
            ],
            'clinical' => [
                'heading' => 'Clinical Experience',
                'description' => "Dr. Falola's documented appointments include adult psychiatry, emergency room psychiatry, treatment-resistant depression, and telepsychiatry roles from 2018 onward.",
            ],
            'research' => [
                'heading' => 'Academic and Research Work',
                'description' => "His listed research interests include clinical trials, psychopharmacology, depression, treatment-resistant depression, suicide, Alzheimer's disease, and predictive data analytics.",
            ],
            'publications' => [
                'heading' => 'Publications',
                'description' => "The practice's published physician profile states that Dr. Falola has published a psychiatry textbook and multiple research papers.",
                'links' => [
                    ['label' => 'View Publications', 'url' => 'https://www.researchgate.net/profile/Michael-Falola', 'style' => 'outline'],
                    ['label' => 'In the News', 'url' => 'https://www.psychiatryonline.org/doi/10.1176/appi.pn.2018.6a26', 'style' => 'text'],
                ],
            ],
            'recognition' => [
                'heading' => 'Professional Appointments and Recognition',
                'paragraphs' => [[
                    'text' => 'During training, Dr. Falola received the inaugural UAB Engel Scholar Award in Psychiatry and first-place recognition in the American Psychiatric Association Annual Mind Games, APA Research Colloquium for Junior Investigators, American Society of Clinical Psychopharmacology Clinical Trials Workshop in Psychopharmacology, and UAB Annual Research Symposium.',
                ]],
                'accordion_title' => 'Current and Past Appointments',
                'accordion_visible' => true,
                'appointments' => [
                    ['role' => 'Psychiatrist', 'organization' => 'Falola Psychiatry Practice', 'dates' => '2025–Present'],
                    ['role' => 'Telepsychiatrist', 'organization' => 'Alsana Eating Recovery Care, Birmingham, Alabama', 'dates' => '2021–2025'],
                    ['role' => 'Assistant Professor, Department of Psychiatry', 'organization' => 'University of Alabama at Birmingham', 'dates' => '2018–2020; 2022–2024'],
                    ['role' => 'Principal Investigator', 'organization' => 'Tilda Research Inc.', 'dates' => '2022–2024'],
                    ['role' => 'Telepsychiatrist', 'organization' => 'MindCare Solutions Group, Inc., Tennessee', 'dates' => '2020–2023'],
                    ['role' => 'Adult Psychiatrist', 'organization' => 'Regional Medical Center, Anniston, Alabama', 'dates' => '2020–2021'],
                    ['role' => 'Adult Psychiatrist', 'organization' => 'River Region Psychiatry Associates, Montgomery, Alabama', 'dates' => '2020–2021; 2023–2025'],
                    ['role' => 'Adult Psychiatrist', 'organization' => 'Treatment Resistant Depression Clinic, UAB', 'dates' => '2018–2020'],
                    ['role' => 'Emergency Room Psychiatrist', 'organization' => 'Department of Psychiatry, UAB', 'dates' => '2018–2020'],
                ],
            ],
            'appointment' => [
                'heading' => 'Schedule an Appointment',
                'description' => 'Schedule an appointment or contact the office to learn more.',
                'image' => $this->image('images/home/appointment-office.webp'),
                'position_x' => 50,
                'position_y' => 50,
                'primary_label' => 'Book an Appointment',
                'secondary_label' => 'Contact Our Office',
                'visible' => true,
            ],
        ];
    }
}
