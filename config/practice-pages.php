<?php

return [
    'telepsychiatry' => [
        'title' => 'Telepsychiatry',
        'sections' => [
            'hero' => ['Page Introduction', 'image'],
            'benefits' => ['Benefits', 'layers'],
            'process' => ['Appointment Process', 'calendar'],
            'care' => ['Virtual Care', 'video'],
            'appointment' => ['Appointment Call to Action', 'calendar'],
            'seo' => ['Search Appearance', 'search'],
        ],
        'content' => [
            'hero' => [
                'heading' => 'Convenient Virtual Care',
                'text' => 'Interactive video and audio appointments make it possible to connect from home or another private location while you are physically located in Alabama.',
                'primary_label' => 'Book an Appointment',
                'secondary_label' => 'Learn How It Works',
                'image' => [
                    'bundled_path' => 'images/telepsychiatry/hero.webp',
                    'alt' => 'A person attending an online healthcare appointment from home.',
                ],
                'position_x' => 50,
                'position_y' => 45,
            ],
            'benefits' => [
                'heading' => 'Why Choose Telepsychiatry?',
                'text' => 'Video and audio appointments can make it easier to access care from a familiar setting.',
                'cards' => [
                    [
                        'heading' => 'Greater Convenience',
                        'text' => 'Connect by video and audio from home or another appropriate private location.',
                    ],
                    [
                        'heading' => 'Appointment Access',
                        'text' => 'Request an available appointment through the practice\'s established booking page.',
                    ],
                    [
                        'heading' => 'A Private Setting',
                        'text' => 'Prepare a quiet, private space and reliable video and audio equipment for your visit.',
                    ],
                    [
                        'heading' => 'Live Video and Audio',
                        'text' => 'Meet with the physician through real-time video and audio communication.',
                    ],
                ],
            ],
            'process' => [
                'heading' => 'A Simple Video Appointment Process',
                'text' => 'The practice\'s existing scheduling and day-of instructions guide each appointment.',
                'cards' => [
                    [
                        'heading' => 'Schedule an Appointment',
                        'text' => 'Use the appointment page to request an available time.',
                    ],
                    [
                        'heading' => 'Follow Appointment Instructions',
                        'text' => 'Visit information is provided at the beginning of the appointment day.',
                    ],
                    [
                        'heading' => 'Join at the Scheduled Time',
                        'text' => 'Use video and audio, and contact the practice if you experience technical problems.',
                    ],
                ],
                'image' => [
                    'bundled_path' => 'images/telepsychiatry/how-it-works.webp',
                    'alt' => 'A person participating in a video appointment on a laptop.',
                ],
                'position_x' => 50,
                'position_y' => 50,
            ],
            'care' => [
                'heading' => 'Care From a Familiar Setting',
                'text' => 'Interactive video and audio can support access to psychiatric care from home. If suitable equipment is not available or an in-person visit is needed, the practice may recommend an office appointment.',
                'image' => [
                    'bundled_path' => 'images/telepsychiatry/compassionate-care.webp',
                    'alt' => 'A person relaxing beside a sunlit window.',
                ],
                'position_x' => 50,
                'position_y' => 43,
            ],
            'appointment' => [
                'heading' => 'Schedule a Telepsychiatry Appointment',
                'text' => 'Schedule an appointment or contact the office to learn more.',
                'primary_label' => 'Book an Appointment',
                'secondary_label' => 'Contact Our Office',
                'image' => [
                    'bundled_path' => 'images/home/appointment-office.webp',
                    'alt' => '',
                ],
                'position_x' => 50,
                'position_y' => 50,
            ],
            'seo' => [
                'title' => 'Telepsychiatry in Alabama | Falola Psychiatry Practice',
                'description' => 'Learn about interactive video and audio appointments from Falola Psychiatry Practice for patients physically located in Alabama.',
            ],
        ],
    ],
    'patient-information' => [
        'title' => 'Patient Information',
        'sections' => [
            'hero' => ['Page Introduction', 'image'],
            'links' => ['Information Cards', 'layers'],
            'preparation' => ['Appointment Preparation', 'calendar'],
            'confirmation' => ['Insurance and Fees Guidance', 'shield'],
            'faq' => ['Frequently Asked Questions', 'file'],
            'portal' => ['Patient Portal', 'external'],
            'seo' => ['Search Appearance', 'search'],
        ],
        'content' => [
            'hero' => [
                'heading' => 'Helpful Information for Your Care',
                'text' => 'Find practical details about appointments, insurance, payment, the patient portal, and other resources to help you prepare for your visit.',
                'primary_label' => 'Book an Appointment',
                'secondary_label' => 'Access Patient Portal',
                'fallback_label' => 'Call for Portal Help',
                'image' => [
                    'bundled_path' => 'images/patient-information/hero.webp',
                    'alt' => 'A thoughtful person seated in a bright living room.',
                ],
                'position_x' => 50,
                'position_y' => 45,
            ],
            'links' => [
                'cards' => [
                    [
                        'heading' => 'Appointments',
                        'text' => 'Prepare for your visit and review practical suggestions.',
                    ],
                    [
                        'heading' => 'Insurance',
                        'text' => 'Learn how to confirm current plan participation.',
                    ],
                    [
                        'heading' => 'Fees & Payment',
                        'text' => 'Find out how to confirm current fees and arrangements.',
                    ],
                    [
                        'heading' => 'FAQs',
                        'text' => 'Review answers based on verified practice information.',
                    ],
                ],
            ],
            'preparation' => [
                'heading' => 'Preparing for Your Visit',
                'text' => 'A little preparation can help you use your appointment time effectively. Follow any specific instructions provided by the practice.',
                'items' => [
                    'Bring valid identification to each visit.',
                    'Consider bringing current insurance information, if applicable.',
                    'Prepare a list of current medications and dosages.',
                    'Note relevant medical history and questions you would like to discuss.',
                ],
                'image' => [
                    'bundled_path' => 'images/patient-information/appointments.webp',
                    'alt' => 'A person writing a preparation list in a notebook.',
                ],
                'position_x' => 50,
                'position_y' => 50,
            ],
            'confirmation' => [
                'heading' => 'Confirm Current Details',
                'insurance_heading' => 'Insurance',
                'fees_heading' => 'Fees & Payment',
                'primary_label' => 'Call to Confirm Details',
                'image' => [
                    'bundled_path' => 'images/patient-information/insurance-payment.webp',
                    'alt' => 'Two people reviewing paperwork together at a desk.',
                ],
                'position_x' => 50,
                'position_y' => 50,
            ],
            'faq' => [
                'heading' => 'Quick Answers from Verified Information',
                'text' => 'These answers use only information confirmed in the existing website audit.',
                'questions' => ['Who is the patient portal for?', 'Where can I attend a telepsychiatry visit?', 'How do I confirm insurance and fees?'],
            ],
            'portal' => [
                'heading' => 'Access the External Patient Portal',
                'text' => 'The portal is for existing patients and opens on a separate Tebra/Kareo website. Falola Psychiatry Practice does not collect portal usernames or passwords on this website.',
                'primary_label' => 'Open Patient Portal',
                'fallback_label' => 'Call for Portal Help',
                'image' => [
                    'bundled_path' => 'images/patient-information/patient-portal.webp',
                    'alt' => 'A person using a laptop at home.',
                ],
                'position_x' => 50,
                'position_y' => 50,
            ],
            'seo' => [
                'title' => 'Patient Information | Falola Psychiatry Practice',
                'description' => 'Review practical appointment, insurance, payment, FAQ, and patient portal information from Falola Psychiatry Practice.',
            ],
        ],
    ],
    'office-fees-policies' => [
        'title' => 'Office Fees & Policies',
        'sections' => [
            'hero' => ['Page Introduction', 'image'],
            'highlights' => ['Page Highlights', 'layers'],
            'fees' => ['Office Fees', 'clipboard'],
            'insurance' => ['Insurance & Payment', 'shield'],
            'policies' => ['Practice Policies', 'file'],
            'contact' => ['Policy Questions', 'phone'],
            'seo' => ['Search Appearance', 'search'],
        ],
        'content' => [
            'hero' => [
                'heading' => 'Office Fees & Practice Policies',
                'text' => 'Review office procedures, payment information, and practice policies for Falola Psychiatry Practice.',
                'primary_label' => 'Book an Appointment',
                'image' => [
                    'bundled_path' => 'images/office-fees-policies/hero.webp',
                    'alt' => 'Documents and a pen arranged on a wooden office desk.',
                ],
                'position_x' => 50,
                'position_y' => 54,
            ],
            'highlights' => [
                'cards' => [
                    [
                        'heading' => 'Office Fees',
                        'text' => 'Review fee wording and payment conditions with the verification notice below.',
                    ],
                    [
                        'heading' => 'Office Procedures',
                        'text' => 'Review appointment, communication, records, and treatment procedures.',
                    ],
                    [
                        'heading' => 'Privacy & HIPAA',
                        'text' => 'Review information about records, privacy, and patient responsibilities.',
                    ],
                ],
            ],
            'fees' => [
                'heading' => 'Office Fees',
            ],
            'insurance' => [
                'heading' => 'Insurance & Payment',
                'text' => 'Appointment and payment details are available in the policies below.',
                'primary_label' => 'Review Patient Information',
            ],
            'policies' => [
                'heading' => 'Practice Policies',
                'text' => 'Select a topic to review office and treatment policies.',
                'image' => [
                    'bundled_path' => 'images/office-fees-policies/policies.webp',
                    'alt' => 'A person writing notes at a wooden desk.',
                ],
                'position_x' => 50,
                'position_y' => 50,
            ],
            'contact' => [
                'heading' => 'Questions About Our Policies?',
                'text' => 'Our office can answer questions about fees, insurance participation, or practice procedures.',
            ],
            'seo' => [
                'title' => 'Office Fees & Practice Policies | Falola Psychiatry Practice',
                'description' => 'Review office procedures, fee information, payment policies, telepsychiatry requirements, records, privacy, and other practice policies.',
            ],
        ],
    ],
];
