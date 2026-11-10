<?php

/*
|--------------------------------------------------------------------------
| Academic programs offered for picking on the graduate form
|--------------------------------------------------------------------------
|
| College → program → fields of study (streams/specialisations). The form also offers
| "Other" for anything not listed, so this list is a convenience, not a rule.
|
| Source: Addis Ababa University's undergraduate program list
| (portal.aau.edu.et/Web/ProgramList, November 2026). Most Ethiopian public universities
| follow the same national program names, so it serves every institution for now.
| A program with no fields listed uses its own name as the field of study.
*/

return [
    'Addis Ababa Institute of Technology (AAiT)' => [
        'Software Engineering' => ['Software Engineering'],
        'Software Engineering and Computing Technology' => ['Software Engineering', 'Information Technology', 'Cyber Security', 'Artificial Intelligence'],
        'Electrical and Computer Engineering' => ['Power Engineering', 'Communication Engineering', 'Computer Engineering', 'Electronics Engineering', 'Industrial Control Engineering'],
        'Civil Engineering' => ['Civil Engineering'],
        'Mechanical Engineering' => ['Mechanical Engineering'],
        'Chemical Engineering' => ['Chemical Engineering'],
        'Biomedical Engineering' => ['Biomedical Engineering'],
        'Information Technology' => ['Information Technology'],
        'Leather Technology' => ['Leather Technology'],
        'Cadastral Surveying and Geomatics' => ['Cadastral Surveying and Geomatics'],
    ],
    'Ethiopian Institute of Architecture, Building Construction and City Development (EiABC)' => [
        'Architecture' => ['Architecture'],
        'Construction Technology and Management' => ['Construction Technology and Management'],
        'Urban Planning and Design' => ['Urban Planning and Design'],
    ],
    'College of Natural and Computational Sciences' => [
        'Computer Science' => ['Computer Science'],
        'Information Systems' => ['Information Systems'],
        'Mathematics' => ['Mathematics'],
        'Statistics' => ['Statistics'],
        'Physics' => ['Physics'],
        'Chemistry' => ['Chemistry'],
        'Biology' => ['Biology'],
        'Geology' => ['Geology'],
        'Sport Science' => ['Sport Science', 'Exercise and Sport Science'],
    ],
    'College of Business and Economics' => [
        'Accounting and Finance' => ['Accounting and Finance'],
        'Economics' => ['Economics'],
        'Management' => ['Management'],
        'Public Administration and Development Management' => ['Public Administration and Development Management'],
        'Business Administration and Information Systems' => ['Business Administration and Information Systems'],
        'Logistics and Supply Chain Management' => ['Logistics and Supply Chain Management'],
        'Marketing Management' => ['Marketing Management'],
        'Administrative Service Management' => ['Administrative Service Management'],
    ],
    'College of Health Sciences' => [
        'Medicine' => ['General Medicine'],
        'Dental Medicine' => ['Dental Medicine'],
        'Pharmacy' => ['Pharmacy'],
        'Nursing' => ['Comprehensive Nursing', 'Child Health Nursing', 'Adult Health Nursing', 'Maternity Health Nursing'],
        'Midwifery' => ['Midwifery'],
        'Anesthesia' => ['Anesthesia'],
        'Medical Laboratory Sciences' => ['Medical Laboratory Sciences'],
        'Medical Radiologic Technology' => ['Medical Radiologic Technology'],
    ],
    'College of Law and Governance Studies' => [
        'Law' => ['Law'],
        'Political Science and International Relations' => ['Political Science and International Relations'],
    ],
    'College of Social Sciences, Arts and Humanities' => [
        'Sociology' => ['Sociology', 'Sociology and Social Anthropology'],
        'Social Work' => ['Social Work'],
        'Psychology' => ['Psychology'],
        'Geography and Environmental Studies' => ['Geography and Environmental Studies'],
        'History and Heritage Studies' => ['History and Heritage Studies'],
        'Archaeology, Heritage and Tourism Management' => ['Archaeology, Heritage and Tourism Management'],
        'Journalism and Communication' => ['Broadcast Journalism', 'Multimedia Journalism'],
        'Public Relations and Strategic Communication' => ['Public Relations and Strategic Communication'],
        'English Language and Literature' => ['English Language and Literature'],
        'Amharic Language, Literature and Folklore' => ['Amharic Language, Literature and Folklore'],
        'Afan Oromo, Literature and Communication' => ['Afan Oromo, Literature and Communication'],
        'Tigrigna Language, Literature and Folklore' => ['Tigrigna Language, Literature and Folklore'],
        'Linguistics' => ['Linguistics'],
        'Ethiopian Sign Language and Deaf Culture Studies' => ['Ethiopian Sign Language and Deaf Culture Studies'],
        'French Language and Professional Skills' => ['French Language and Professional Skills'],
        'Chinese Language' => ['Chinese Language'],
        'Arabic Language and Communication' => ['Arabic Language and Communication'],
    ],
    'College of Education and Behavioral Studies' => [
        'Educational Planning and Management' => ['Educational Planning and Management'],
        'Special Needs and Inclusive Education' => ['Special Needs and Inclusive Education'],
        'Civics and Ethical Education' => ['Civics and Ethical Education'],
        'Physical Education' => ['Physical Education'],
    ],
    'College of Performing and Visual Arts' => [
        'Fine Arts' => ['Painting', 'Sculpture', 'Printmaking', 'Industrial Design', 'Art Education', 'Interdisciplinary Visual Arts'],
        'Music' => ['Music', 'Jazz Performance'],
        'Theatre and Film Arts' => ['Theatre Arts', 'Film Studies'],
    ],
    'College of Veterinary Medicine and Agriculture' => [
        'Veterinary Medicine' => ['Veterinary Medicine'],
        'Animal Science' => ['Animal Science'],
        'Plant Science' => ['Plant Science'],
        'Horticulture' => ['Horticulture'],
        'Agricultural Economics' => ['Agricultural Economics'],
    ],
];
