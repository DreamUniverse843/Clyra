<?php

return [
    'start' => [
        'title' => 'Getting started',
        'route' => 'workspaces',
        'action' => 'Open dashboard',
        'sections' => [
            'login' => [
                'heading' => 'Sign in and check your roles',
                'steps' => [
                    'Sign in with the email and password issued by your teacher or administrator. Keep the initial password safe. It appears only once.',
                    'Check your name and roles in the sidebar. If a competition is missing, ask your administrator to check your UID, competition and organization.',
                    'If you have multiple roles, open the matching workspace on the dashboard. Check the competition and organization before switching.',
                ],
            ],
            'inbox' => [
                'heading' => 'Read announcements and messages',
                'steps' => [
                    'See the latest public announcement on the sign-in page and dashboard. Open the bell menu and select a title to read a new message.',
                    'Open Messages in the sidebar to revisit your inbox. Select Mark all as read to clear the unread count.',
                ],
            ],
            'account' => [
                'heading' => 'Language and profile',
                'steps' => [
                    'Select English or 简体中文 in the top bar. You can also change languages on the sign-in and setup screens.',
                    'Open Profile in the account menu to find your UID or upload and save a photo. Sign out when using a shared computer.',
                ],
            ],
        ],
    ],
    'contestant' => [
        'title' => 'Contestants',
        'route' => 'submissions',
        'action' => 'My entries',
        'sections' => [
            'join' => [
                'heading' => 'Register with a code',
                'steps' => [
                    'Check My competitions on your dashboard. If your teacher has already registered you, select Submit entry next to your competition.',
                    'For individual registration, get a code from a competition or system administrator. To represent an organization, use its code. Its teachers will check your entries.',
                    'Select Enter registration code, enter all eight digits and click Next. Check the competition, dates, registration type and organization before confirming. Register once per competition. Contact an administrator for changes.',
                ],
            ],
            'submit' => [
                'heading' => 'Submit your work',
                'steps' => [
                    'Open My entries on the dashboard and select the competition and organization. If none are open, check the submission window and your contestant role.',
                    'Enter the title. Remove your name, school, contact details and introductions from the text, video, audio and file properties.',
                    'Choose a TXT, PDF, JPG, PNG, MP3, MP4 or WebM file. Select Submit entry. Check the code in Submission history and download your file to verify it.',
                ],
            ],
            'track' => [
                'heading' => 'Track and resubmit',
                'steps' => [
                    'Pending teacher review means the file is awaiting a check. If returned, read the reason and select a corrected file on the same row. Click Resubmit before registration closes.',
                    'After approval the entry awaits assignment and scoring. Once all scores are in, wait for publication and return here for your average and feedback.',
                ],
            ],
        ],
        'role' => 'CONTESTANT',
    ],
    'school' => [
        'title' => 'School coordinators',
        'route' => 'workspaces',
        'action' => 'Organization workspaces',
        'sections' => [
            'roster' => [
                'heading' => 'Enroll contestants',
                'steps' => [
                    'Generate a group registration code in the organization workspace and share all eight digits with members. Replacing or disabling it preserves existing registrations.',
                    'In Organization workspaces, check the competition and organization and open Manage entries.',
                    'Under Add contestant, enter the email and a name for a new account. Leave the password blank to generate one. Existing users keep their password. Deliver each new password privately.',
                    'Check the roster. Revoking a delegation you issued removes that grant. Independent grants are managed separately.',
                ],
            ],
            'check' => [
                'heading' => 'Approve or return an entry',
                'steps' => [
                    'In Organization entries, download the latest file. Check its content, metadata and playback, including bylines, affiliations, opening credits and spoken names.',
                    'Click Approve after checking anonymity. Otherwise give a reason and select Return for changes. Allow time for resubmission and check the new file.',
                    'To enter work on behalf of your organization, use Register entry, supply a unique code and title, then upload a checked anonymous file. These entries belong to the organization. Published results appear in the table.',
                ],
            ],
        ],
        'role' => 'SCHOOL_ADMIN',
    ],
    'review-manager' => [
        'title' => 'Review coordinators',
        'route' => 'workspaces',
        'action' => 'Organization workspaces',
        'sections' => [
            'invite' => [
                'heading' => 'Delegate reviews',
                'steps' => [
                    'Find the reviewing organization on your dashboard and select Manage reviews.',
                    'Enter an email under Add reviewer and submit. Check the reviewer list. To score work yourself, obtain a separate Reviewer grant.',
                ],
            ],
            'assign' => [
                'heading' => 'Assign and reassign',
                'steps' => [
                    'Expand a task, select a reviewer, enter the batch and assign it. Use different reviewers for each entry and avoid authors and members of the submitting organization.',
                    'To reassign a task, give a reason and select a new reviewer. The old score moves to history and the replacement must score again.',
                ],
            ],
        ],
        'role' => 'SCORE_ADMIN',
    ],
    'reviewer' => [
        'title' => 'Reviewers',
        'route' => 'review.assignments',
        'action' => 'My reviews',
        'sections' => [
            'read' => [
                'heading' => 'Open an anonymous task',
                'steps' => [
                    'Open My reviews, choose a pending task and download the review file.',
                    'If you recognize the author, have a conflict or cannot open the file, contact your review coordinator before scoring.',
                ],
            ],
            'score' => [
                'heading' => 'Save a draft and submit',
                'steps' => [
                    'Enter whole numbers within each limit. Zero counts. Leave identifying details out of comments. Select Save draft to resume later.',
                    'Check the values and select Submit scores. Submitted scores are locked. Contact an administrator with a reason to request a correction.',
                ],
            ],
        ],
        'role' => 'SCORE',
    ],
    'admin' => [
        'title' => 'System administrators',
        'route' => 'manage.competitions',
        'action' => 'Competitions',
        'sections' => [
            'setup' => [
                'heading' => 'Set up a competition',
                'steps' => [
                    'On first installation run php artisan clyra:setup-token on the server. Enter the token in setup, set the site name and time zone, and create the first administrator.',
                    'Create a competition under Competitions. Set the edition, dates, criteria and number of reviews. Set the phase to Registration open to accept entries.',
                    'Choose registration options and optionally enter a competition administrator UID. System administrators can issue individual codes from competition details. Competition administrators use their dashboard. Open View individual contestants and entries to check submissions.',
                    'For contestants who will register themselves, select Contestant and Self-registration when creating their accounts. Organization administrators issue group codes in their own workspace.',
                    'Create organizations in Organizations and enroll each as a submitting or reviewing organization for this competition.',
                ],
            ],
            'communications' => [
                'heading' => 'Configure the site and publish notices',
                'steps' => [
                    'In Settings, enter site details, the default language, time zone and upload limit. Save the changes. The contact email appears on the public sign-in page.',
                    'Open Appearance. Select a light or dark sidebar and preview the navigation colors. Upload a site logo, browser icon and sign-in background. Save and check the sign-in page in a private window.',
                    'In Footer and project credit, select a credit style and enter the footer for each language. Use © {year} [{site_name}]({site_url}) to show the year and a link to your site. Preview each language and save.',
                    'Open Notices and announcements and select New notice. Address a message by UID, email, role or to all users. Role delivery covers all competitions.',
                    'Public announcements appear on the sign-in page and dashboard. Choose the combined delivery method to also message all active accounts. Add an English version if needed.',
                    'Save a draft or publish. Open a title to update or withdraw it. Check read and delivery counts in the publication history.',
                ],
            ],
            'mailbox' => [
                'heading' => 'Email and automatic replies',
                'steps' => [
                    'Enable SMTP and POP3 with your provider and obtain app passwords. Open System mailbox in Settings, then enter the email address, hosts, encryption methods, ports and app passwords.',
                    'Enable incoming and outgoing mail. To send receipts, turn on automatic replies and edit the receipt message. Save and select Check mail to import existing messages. Copies stay on the server.',
                    'Run php artisan schedule:work on the server or schedule php artisan schedule:run every minute with cron. The scheduler fetches up to 20 messages every five minutes. Run php artisan clyra:mail-sync for a manual sync.',
                    'After the first sync, new direct messages can trigger a receipt, up to one per sender every 24 hours. The system skips bounces, marked automated messages and mailing lists.',
                    'Open a subject to read and reply. Use the original mailbox for attachments and messages over 5 MB. Check the outbox and verify SMTP settings before resending a failed message.',
                ],
            ],
            'people' => [
                'heading' => 'Accounts and roles',
                'steps' => [
                    'In Users, create an account or find it by UID. Grant a role and select the competition and organization. System administrators have global access.',
                    'For bulk creation download the CSV template, save the email,name columns as UTF-8 and upload one role and organization per batch. Download the result and distribute passwords individually.',
                ],
            ],
            'dispatch' => [
                'heading' => 'Generate and allocate tasks',
                'steps' => [
                    'After teachers finish their checks, set the phase to In review. Preview and generate tasks in the competition. Missing or unapproved files are skipped.',
                    'In Review allocation, choose a reviewing organization per task and ask its coordinator to assign reviewers. Generating again only fills missing tasks.',
                ],
            ],
            'publish' => [
                'heading' => 'Verify and publish',
                'steps' => [
                    'In Results check progress and open an entry code to inspect scores and assignment history. Give a reason for corrections. The original values are retained.',
                    'Once all scores are in, review comments and write anonymous feedback for release. Click Publish results. Withdraw published results before correcting them, then verify and publish again.',
                    'Export an anonymous CSV from Results. Check Activity log for assignments, file downloads and scoring.',
                ],
            ],
        ],
        'role' => 'ALL',
    ],
];
