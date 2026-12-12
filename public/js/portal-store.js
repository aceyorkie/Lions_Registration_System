/**
 * Lions Club Management Portal — Mock Data Store & Demo Session (Phase 2 UI Only)
 * No database or real authentication; state persists in localStorage for demo continuity.
 */
(() => {
    'use strict';

    const DATA_KEY = 'lions_portal_data_v1';
    const SESSION_KEY = 'lions_portal_session_v1';

    const DEMO_ACCOUNTS = {
        admin: {
            role: 'admin',
            name: 'Elena Santos',
            title: 'System Administrator',
            email: 'admin@lionsclub.org',
            initials: 'ES',
            council: null,
        },
        council: {
            role: 'council',
            name: 'Marco Reyes',
            title: 'Council Representative',
            email: 'council@lionsclub.org',
            initials: 'MR',
            council: 'District Council A',
        },
    };

    const seedData = () => ({
        activities: [
            {
                id: 'ACT-001', slug: 'medical-mission', name: 'Medical Mission', icon: 'hand-heart',
                venue: 'Venue A – Main Hall', schedule: '2026-12-12 · 08:00 AM – 12:00 PM',
                description: 'Community medical consultations, vision screening, and health outreach.',
                availability: 'Open', status: 'Active', checkinStatus: 'Active', requireApprovedPayment: true,
            },
            {
                id: 'ACT-002', slug: 'fun-run', name: 'Fun Run', icon: 'leaf',
                venue: 'Venue B – Civic Track & Oval', schedule: '2026-12-12 · 06:00 AM – 09:30 AM',
                description: 'Charity fun run promoting community wellness and Lions Club fellowship.',
                availability: 'Open', status: 'Active', checkinStatus: 'Active', requireApprovedPayment: true,
            },
            {
                id: 'ACT-003', slug: 'feeding-program', name: 'Feeding Program', icon: 'eye',
                venue: 'Venue C – Community Pavilion', schedule: '2026-12-12 · 11:30 AM – 02:30 PM',
                description: 'Nutritious meal distribution and family support outreach.',
                availability: 'Limited Slots', status: 'Active', checkinStatus: 'Upcoming', requireApprovedPayment: true,
            },
            {
                id: 'ACT-004', slug: 'seminar', name: 'Seminar', icon: 'trophy',
                venue: 'Venue D – Conference Auditorium', schedule: '2026-12-11 · 01:00 PM – 04:30 PM',
                description: 'Leadership workshop and Lions Club community service forum.',
                availability: 'Open', status: 'Active', checkinStatus: 'Completed', requireApprovedPayment: true,
            },
        ],
        clubs: [
            { id: 'CLB-001', slug: 'club-a', name: 'Club A', description: 'Placeholder overview for Club A chapter.', council: 'District Council A', createdAt: '2026-10-12', status: 'Active' },
            { id: 'CLB-002', slug: 'club-b', name: 'Club B', description: 'Placeholder overview for Club B chapter.', council: 'District Council A', createdAt: '2026-10-18', status: 'Active' },
            { id: 'CLB-003', slug: 'club-c', name: 'Club C', description: 'Placeholder overview for Club C chapter.', council: 'District Council B', createdAt: '2026-10-25', status: 'Active' },
            { id: 'CLB-004', slug: 'club-d', name: 'Club D', description: 'Placeholder overview for Club D chapter.', council: 'District Council B', createdAt: '2026-11-02', status: 'Active' },
            { id: 'CLB-005', slug: 'club-e', name: 'Club E', description: 'Placeholder overview for Club E chapter.', council: 'District Council C', createdAt: '2026-11-09', status: 'Active' },
        ],
        participants: [
            {
                id: 'LC-2026-001', fullName: 'Juan Dela Cruz', email: 'juan.delacruz@example.com',
                address: '142 Rizal Avenue, Sample City', activityId: 'ACT-001', registeredActivityIds: ['ACT-001', 'ACT-002'], clubId: 'CLB-001',
                paymentStatus: 'Approved', attendanceStatus: 'Not Checked In', registeredAt: '2026-11-28',
                payment: { amount: 1500, method: 'Bank Transfer', reference: 'BT-8824109', submittedAt: '2026-11-28 09:42', receiptFile: 'receipt-lc-001.png' },
                qr: { token: 'LCQR-4A9F-82B1-C7D3', status: 'Sent', generatedAt: '2026-11-28 10:15' },
                emailConfirmation: { status: 'Sent', sentAt: '2026-11-28 10:15', note: 'UI prototype record' },
            },
            {
                id: 'LC-2026-002', fullName: 'Maria Clara Mendoza', email: 'maria.mendoza@example.com',
                address: '88 Bonifacio St, North District', activityId: 'ACT-002', registeredActivityIds: ['ACT-002', 'ACT-003'], clubId: 'CLB-002',
                paymentStatus: 'Approved', attendanceStatus: 'Attended', registeredAt: '2026-11-29',
                payment: { amount: 1500, method: 'GCash / E-Wallet', reference: 'EW-9930124', submittedAt: '2026-11-29 14:15', receiptFile: 'receipt-lc-002.png' },
                qr: { token: 'LCQR-7E2C-51D9-A4F8', status: 'Sent', generatedAt: '2026-11-29 14:40' },
                emailConfirmation: { status: 'Sent', sentAt: '2026-11-29 14:40', note: 'UI prototype record' },
            },
            {
                id: 'LC-2026-003', fullName: 'Rafael Bautista', email: 'rafael.bautista@example.com',
                address: '27 Mabini Blvd, Eastview', activityId: 'ACT-001', clubId: 'CLB-001',
                paymentStatus: 'Pending', attendanceStatus: 'Not Checked In', registeredAt: '2026-11-30',
                payment: { amount: 1500, method: 'Bank Transfer', reference: 'BT-8841220', submittedAt: '2026-11-30 10:20', receiptFile: 'receipt-lc-003.png' },
                qr: { token: null, status: 'Not Generated', generatedAt: null },
                emailConfirmation: { status: 'Pending', sentAt: null, note: null },
            },
            {
                id: 'LC-2026-004', fullName: 'Clarissa Villanueva', email: 'clarissa.v@example.com',
                address: '509 Luna Road, Westside', activityId: 'ACT-003', registeredActivityIds: ['ACT-003', 'ACT-004'], clubId: 'CLB-003',
                paymentStatus: 'Approved', attendanceStatus: 'Checked In', registeredAt: '2026-12-01',
                payment: { amount: 1500, method: 'Over-the-Counter', reference: 'OTC-441092', submittedAt: '2026-12-01 11:05', receiptFile: 'receipt-lc-004.png' },
                qr: { token: 'LCQR-9B3E-60A2-F1C5', status: 'Sent', generatedAt: '2026-12-01 11:30' },
                emailConfirmation: { status: 'Sent', sentAt: '2026-12-01 11:30', note: 'UI prototype record' },
            },
            {
                id: 'LC-2026-005', fullName: 'Antonio Morales', email: 'antonio.morales@example.com',
                address: '74 Quezon Street, Central Town', activityId: 'ACT-004', clubId: 'CLB-004',
                paymentStatus: 'Pending', attendanceStatus: 'Not Checked In', registeredAt: '2026-12-01',
                payment: { amount: 1500, method: 'GCash / E-Wallet', reference: 'EW-9951844', submittedAt: '2026-12-01 16:40', receiptFile: 'receipt-lc-005.png' },
                qr: { token: null, status: 'Not Generated', generatedAt: null },
                emailConfirmation: { status: 'Pending', sentAt: null, note: null },
            },
            {
                id: 'LC-2026-006', fullName: 'Patricia Lim', email: 'patricia.lim@example.com',
                address: '19 Emerald Drive, Harbor View', activityId: 'ACT-002', registeredActivityIds: ['ACT-001', 'ACT-002', 'ACT-004'], clubId: 'CLB-002',
                paymentStatus: 'Approved', attendanceStatus: 'Not Checked In', registeredAt: '2026-12-02',
                payment: { amount: 1500, method: 'Bank Transfer', reference: 'BT-8865102', submittedAt: '2026-12-02 08:50', receiptFile: 'receipt-lc-006.png' },
                qr: { token: 'LCQR-2D8A-19F4-E6B7', status: 'Sent', generatedAt: '2026-12-02 09:15' },
                emailConfirmation: { status: 'Sent', sentAt: '2026-12-02 09:15', note: 'UI prototype record' },
            },
            {
                id: 'LC-2026-007', fullName: 'Gabriel Navarro', email: 'gabriel.navarro@example.com',
                address: '305 Laurel Ave, South Park', activityId: 'ACT-003', clubId: 'CLB-005',
                paymentStatus: 'Rejected', attendanceStatus: 'Not Checked In', registeredAt: '2026-12-03',
                payment: { amount: 1500, method: 'Bank Transfer', reference: 'BT-INVALID-77', submittedAt: '2026-12-03 13:18', receiptFile: 'receipt-lc-007.png' },
                qr: { token: null, status: 'Not Generated', generatedAt: null },
                emailConfirmation: { status: 'Pending', sentAt: null, note: null },
            },
            {
                id: 'LC-2026-008', fullName: 'Sofia Mercado', email: 'sofia.mercado@example.com',
                address: '62 Acacia Lane, Greenfield', activityId: 'ACT-001', registeredActivityIds: ['ACT-001', 'ACT-003'], clubId: 'CLB-003',
                paymentStatus: 'Approved', attendanceStatus: 'Attended', registeredAt: '2026-12-04',
                payment: { amount: 1500, method: 'GCash / E-Wallet', reference: 'EW-9972210', submittedAt: '2026-12-04 15:02', receiptFile: 'receipt-lc-008.png' },
                qr: { token: 'LCQR-6C1F-38E7-B9A2', status: 'Sent', generatedAt: '2026-12-04 15:25' },
                emailConfirmation: { status: 'Sent', sentAt: '2026-12-04 15:25', note: 'UI prototype record' },
            },
            {
                id: 'LC-2026-009', fullName: 'Miguel Aquino', email: 'miguel.aquino@example.com',
                address: '118 Kalayaan Rd, Metro Bay', activityId: 'ACT-004', clubId: 'CLB-001',
                paymentStatus: 'Pending', attendanceStatus: 'Not Checked In', registeredAt: '2026-12-05',
                payment: { amount: 1500, method: 'Bank Transfer', reference: 'BT-8890415', submittedAt: '2026-12-05 09:11', receiptFile: 'receipt-lc-009.png' },
                qr: { token: null, status: 'Not Generated', generatedAt: null },
                emailConfirmation: { status: 'Pending', sentAt: null, note: null },
            },
            {
                id: 'LC-2026-010', fullName: 'Isabella Soriano', email: 'isabella.s@example.com',
                address: '410 Pearl Street, Civic Center', activityId: 'ACT-002', registeredActivityIds: ['ACT-002', 'ACT-004'], clubId: 'CLB-004',
                paymentStatus: 'Approved', attendanceStatus: 'Not Checked In', registeredAt: '2026-12-05',
                payment: { amount: 1500, method: 'Over-the-Counter', reference: 'OTC-448912', submittedAt: '2026-12-05 17:30', receiptFile: 'receipt-lc-010.png' },
                qr: { token: 'LCQR-5F4B-94C3-D2E1', status: 'Sent', generatedAt: '2026-12-05 18:05' },
                emailConfirmation: { status: 'Sent', sentAt: '2026-12-05 18:05', note: 'UI prototype record' },
            },
            {
                id: 'LC-2026-011', fullName: 'Lorenzo Castillo', email: 'lorenzo.c@example.com',
                address: '220 Sampaguita St, Midtown', activityId: 'ACT-001', clubId: 'CLB-005',
                paymentStatus: 'Pending', attendanceStatus: 'Not Checked In', registeredAt: '2026-12-06',
                payment: { amount: 1500, method: 'GCash / E-Wallet', reference: 'EW-9989012', submittedAt: '2026-12-06 11:24', receiptFile: 'receipt-lc-011.png' },
                qr: { token: null, status: 'Not Generated', generatedAt: null },
                emailConfirmation: { status: 'Pending', sentAt: null, note: null },
            },
            {
                id: 'LC-2026-012', fullName: 'Camille Ramos', email: 'camille.ramos@example.com',
                address: '95 Maharlika Ave, Highlands', activityId: 'ACT-003', clubId: 'CLB-001',
                paymentStatus: 'Approved', attendanceStatus: 'Not Checked In', registeredAt: '2026-12-06',
                payment: { amount: 1500, method: 'Bank Transfer', reference: 'BT-8901128', submittedAt: '2026-12-06 14:48', receiptFile: 'receipt-lc-012.png' },
                qr: { token: 'LCQR-8D2A-73B5-E9C4', status: 'Generated', generatedAt: '2026-12-06 15:10' },
                emailConfirmation: { status: 'Failed', sentAt: null, note: 'Sample failed state — SMTP backend required for delivery' },
            },
        ],
        tickets: {
            totalPool: 30000,
            minNumber: 1,
            maxNumber: 30000,
            defaultPricePerTicket: 100,
            councilRanges: [
                {
                    id: 'CAL-001', council: 'District Council A', startNumber: 1, endNumber: 5000,
                    canApprovePayments: true, allocatedBy: 'Elena Santos (Admin)', allocatedAt: '2026-11-10',
                    notes: 'Initial allocation for District Council A (000001–005000)',
                },
                {
                    id: 'CAL-002', council: 'District Council B', startNumber: 5001, endNumber: 10000,
                    canApprovePayments: true, allocatedBy: 'Elena Santos (Admin)', allocatedAt: '2026-11-12',
                    notes: 'Initial allocation for District Council B (005001–010000)',
                },
                {
                    id: 'CAL-003', council: 'District Council C', startNumber: 10001, endNumber: 15000,
                    canApprovePayments: false, allocatedBy: 'Elena Santos (Admin)', allocatedAt: '2026-11-15',
                    notes: 'Initial allocation for District Council C (010001–015000)',
                },
            ],
            individualAssignments: [
                {
                    id: 'ASN-2026-001', paymentToken: 'pay-asn-001-ace',
                    participantName: 'Ace Mendoza', email: 'ace.mendoza@example.com', contactNumber: '+63 917 555 0101',
                    startNumber: 1, endNumber: 1000, quantity: 1000, pricePerTicket: 100, totalAmount: 100000,
                    council: 'District Council A', assignedBy: 'Marco Reyes (Council)', assignedByRole: 'council', assignedAt: '2026-11-18',
                    assignmentStatus: 'Assigned', paymentStatus: 'Paid',
                    paymentProof: { fileName: 'ace-bank-slip.png', submittedAt: '2026-11-19 10:15', method: 'Bank Transfer', reference: 'BT-7782101', imageUrl: null },
                    paymentReviewedBy: 'Elena Santos (Admin)', paymentReviewedAt: '2026-11-19 14:20', rejectionReason: null,
                    digitalTicketStatus: 'Delivered', digitalGeneratedAt: '2026-11-19 14:20',
                    physicalStatus: 'Released', physicalReleasedQty: 1000,
                    physicalReleases: [{ startNumber: 1, endNumber: 1000, quantity: 1000, releasedAt: '2026-11-21 09:30', releasedBy: 'Marco Reyes (Council)', notes: 'Handed over in person' }],
                },
                {
                    id: 'ASN-2026-002', paymentToken: 'pay-asn-002-bea',
                    participantName: 'Beatriz Soriano', email: 'beatriz.s@example.com', contactNumber: '+63 917 555 0102',
                    startNumber: 1001, endNumber: 1500, quantity: 500, pricePerTicket: 100, totalAmount: 50000,
                    council: 'District Council A', assignedBy: 'Marco Reyes (Council)', assignedByRole: 'council', assignedAt: '2026-11-22',
                    assignmentStatus: 'Assigned', paymentStatus: 'Paid',
                    paymentProof: { fileName: 'beatriz-ewallet.png', submittedAt: '2026-11-23 11:05', method: 'GCash / E-Wallet', reference: 'EW-5520194', imageUrl: null },
                    paymentReviewedBy: 'Marco Reyes (Council)', paymentReviewedAt: '2026-11-23 15:40', rejectionReason: null,
                    digitalTicketStatus: 'Generated', digitalGeneratedAt: '2026-11-23 15:40',
                    physicalStatus: 'Not Yet Released', physicalReleasedQty: 0,
                    physicalReleases: [],
                },
                {
                    id: 'ASN-2026-003', paymentToken: 'pay-asn-003-carlo',
                    participantName: 'Carlo Dizon', email: 'carlo.dizon@example.com', contactNumber: '+63 917 555 0103',
                    startNumber: 1501, endNumber: 1750, quantity: 250, pricePerTicket: 100, totalAmount: 25000,
                    council: 'District Council A', assignedBy: 'Marco Reyes (Council)', assignedByRole: 'council', assignedAt: '2026-11-28',
                    assignmentStatus: 'Assigned', paymentStatus: 'Payment Submitted',
                    paymentProof: { fileName: 'carlo-receipt-250.png', submittedAt: '2026-11-29 09:12', method: 'Bank Transfer', reference: 'BT-8910442', imageUrl: null },
                    paymentReviewedBy: null, paymentReviewedAt: null, rejectionReason: null,
                    digitalTicketStatus: 'Not Generated', digitalGeneratedAt: null,
                    physicalStatus: 'Not Yet Released', physicalReleasedQty: 0,
                    physicalReleases: [],
                },
                {
                    id: 'ASN-2026-004', paymentToken: 'pay-asn-004-diana',
                    participantName: 'Diana Velasquez', email: 'diana.v@example.com', contactNumber: '+63 917 555 0104',
                    startNumber: 1751, endNumber: 2000, quantity: 250, pricePerTicket: 100, totalAmount: 25000,
                    council: 'District Council A', assignedBy: 'Marco Reyes (Council)', assignedByRole: 'council', assignedAt: '2026-12-01',
                    assignmentStatus: 'Assigned', paymentStatus: 'Unpaid',
                    paymentProof: null,
                    paymentReviewedBy: null, paymentReviewedAt: null, rejectionReason: null,
                    digitalTicketStatus: 'Not Generated', digitalGeneratedAt: null,
                    physicalStatus: 'Not Yet Released', physicalReleasedQty: 0,
                    physicalReleases: [],
                },
                {
                    id: 'ASN-2026-005', paymentToken: 'pay-asn-005-eduardo',
                    participantName: 'Eduardo Tan', email: 'eduardo.tan@example.com', contactNumber: '+63 917 555 0105',
                    startNumber: 2001, endNumber: 2200, quantity: 200, pricePerTicket: 100, totalAmount: 20000,
                    council: 'District Council A', assignedBy: 'Marco Reyes (Council)', assignedByRole: 'council', assignedAt: '2026-12-02',
                    assignmentStatus: 'Assigned', paymentStatus: 'Rejected',
                    paymentProof: { fileName: 'blurry-slip.jpg', submittedAt: '2026-12-02 16:45', method: 'Bank Transfer', reference: 'BT-UNREADABLE', imageUrl: null },
                    paymentReviewedBy: 'Elena Santos (Admin)', paymentReviewedAt: '2026-12-03 10:00',
                    rejectionReason: 'Uploaded receipt image is cropped and missing the reference number. Please re-upload a clear copy.',
                    digitalTicketStatus: 'Not Generated', digitalGeneratedAt: null,
                    physicalStatus: 'Not Yet Released', physicalReleasedQty: 0,
                    physicalReleases: [],
                },
                {
                    id: 'ASN-2026-006', paymentToken: 'pay-asn-006-roberto',
                    participantName: 'Dr. Roberto Sy', email: 'roberto.sy@example.com', contactNumber: '+63 917 555 0106',
                    startNumber: 15001, endNumber: 17000, quantity: 2000, pricePerTicket: 100, totalAmount: 200000,
                    council: null, assignedBy: 'Elena Santos (Admin)', assignedByRole: 'admin', assignedAt: '2026-11-20',
                    assignmentStatus: 'Assigned', paymentStatus: 'Paid',
                    paymentProof: { fileName: 'roberto-wire-200k.png', submittedAt: '2026-11-21 13:10', method: 'Bank Transfer', reference: 'BT-9901244', imageUrl: null },
                    paymentReviewedBy: 'Elena Santos (Admin)', paymentReviewedAt: '2026-11-21 15:00', rejectionReason: null,
                    digitalTicketStatus: 'Delivered', digitalGeneratedAt: '2026-11-21 15:00',
                    physicalStatus: 'Partially Released', physicalReleasedQty: 1000,
                    physicalReleases: [{ startNumber: 15001, endNumber: 16000, quantity: 1000, releasedAt: '2026-11-25 11:00', releasedBy: 'Elena Santos (Admin)', notes: 'First batch of 1,000 booklets released' }],
                },
                {
                    id: 'ASN-2026-007', paymentToken: 'pay-asn-007-liza',
                    participantName: 'Liza Evangelista', email: 'liza.evangelista@example.com', contactNumber: '+63 917 555 0107',
                    startNumber: 5001, endNumber: 6000, quantity: 1000, pricePerTicket: 100, totalAmount: 100000,
                    council: 'District Council B', assignedBy: 'Elena Santos (Admin)', assignedByRole: 'admin', assignedAt: '2026-11-25',
                    assignmentStatus: 'Assigned', paymentStatus: 'Payment Submitted',
                    paymentProof: { fileName: 'liza-transfer-100k.png', submittedAt: '2026-11-26 14:22', method: 'Bank Transfer', reference: 'BT-9941802', imageUrl: null },
                    paymentReviewedBy: null, paymentReviewedAt: null, rejectionReason: null,
                    digitalTicketStatus: 'Not Generated', digitalGeneratedAt: null,
                    physicalStatus: 'Not Yet Released', physicalReleasedQty: 0,
                    physicalReleases: [],
                },
            ],
            history: [
                { time: '2026-12-03 10:00', action: 'Payment Rejected', target: 'Eduardo Tan (002001–002200)', quantity: 200, by: 'Elena Santos (Admin)', scope: 'District Council A', notes: 'Receipt image cropped; participant may re-upload via payment link' },
                { time: '2026-11-29 09:12', action: 'Payment Submitted', target: 'Carlo Dizon (001501–001750)', quantity: 250, by: 'Participant (Payment Link)', scope: 'District Council A', notes: 'Uploaded carlo-receipt-250.png' },
                { time: '2026-11-25 11:00', action: 'Physical Release (Partial)', target: 'Dr. Roberto Sy (015001–016000)', quantity: 1000, by: 'Elena Santos (Admin)', scope: 'admin', notes: 'First batch of 1,000 booklets released' },
                { time: '2026-11-23 15:40', action: 'Payment Approved & Digital Tickets Generated', target: 'Beatriz Soriano (001001–001500)', quantity: 500, by: 'Marco Reyes (Council)', scope: 'District Council A', notes: '500 digital tickets generated' },
                { time: '2026-11-21 09:30', action: 'Physical Release (Full)', target: 'Ace Mendoza (000001–001000)', quantity: 1000, by: 'Marco Reyes (Council)', scope: 'District Council A', notes: 'Handed over in person' },
                { time: '2026-11-10 08:45', action: 'Council Range Allocated', target: 'District Council A (000001–005000)', quantity: 5000, by: 'Elena Santos (Admin)', scope: 'admin', notes: 'Initial allocation for District Council A' },
            ],
        },
        attendanceRecords: [
            {
                id: 'CHK-2026-001', participantId: 'LC-2026-008', participantName: 'Sofia Mercado',
                activityId: 'ACT-001', activityName: 'Medical Mission', venue: 'Venue A – Main Hall',
                date: '2026-12-10', time: '08:19 AM', status: 'Checked In', staffName: 'Elena Santos (Admin)',
            },
            {
                id: 'CHK-2026-002', participantId: 'LC-2026-002', participantName: 'Maria Clara Mendoza',
                activityId: 'ACT-002', activityName: 'Fun Run', venue: 'Venue B – Civic Track & Oval',
                date: '2026-12-10', time: '06:42 AM', status: 'Checked In', staffName: 'Elena Santos (Admin)',
            },
            {
                id: 'CHK-2026-003', participantId: 'LC-2026-004', participantName: 'Clarissa Villanueva',
                activityId: 'ACT-004', activityName: 'Seminar', venue: 'Venue D – Conference Auditorium',
                date: '2026-12-09', time: '01:15 PM', status: 'Checked In', staffName: 'Elena Santos (Admin)',
            },
            {
                id: 'CHK-2026-004', participantId: 'LC-2026-010', participantName: 'Isabella Soriano',
                activityId: 'ACT-004', activityName: 'Seminar', venue: 'Venue D – Conference Auditorium',
                date: '2026-12-09', time: '01:28 PM', status: 'Checked In', staffName: 'Elena Santos (Admin)',
            },
        ],
        scanLog: [
            { time: '10:42 AM', regId: 'LC-2026-002', name: 'Maria Clara Mendoza', activity: 'Fun Run', result: 'Verified', attendance: 'Checked In' },
            { time: '10:35 AM', regId: 'LC-2026-004', name: 'Clarissa Villanueva', activity: 'Seminar', result: 'Verified', attendance: 'Checked In' },
            { time: '10:19 AM', regId: 'LC-2026-008', name: 'Sofia Mercado', activity: 'Medical Mission', result: 'Already Checked In', attendance: 'Checked In' },
        ],
        activityFeed: [
            { text: '<strong>Lorenzo Castillo</strong> submitted registration for Activity A', time: '18 mins ago', tone: 'blue' },
            { text: '<strong>Camille Ramos</strong> payment was manually approved by Elena Santos', time: '1 hour ago', tone: 'green' },
            { text: '<strong>District Council A</strong> recorded 400 distributed tickets', time: '3 hours ago', tone: 'yellow' },
            { text: '<strong>Gabriel Navarro</strong> payment receipt flagged as Rejected', time: 'Yesterday', tone: 'blue' },
        ],
        notifications: [
            { id: 'n1', title: '4 payments awaiting manual review', meta: 'Participants · Pending approval', unread: true, role: 'admin' },
            { id: 'n2', title: 'New registration from Lorenzo Castillo', meta: 'Activity A · Club E', unread: true, role: 'admin' },
            { id: 'n3', title: 'District Council A has 2,000 unassigned tickets', meta: 'Tickets · Council allocation', unread: true, role: 'all' },
            { id: 'n4', title: 'Club directory synced with Phase 1 form', meta: 'Clubs · 5 active clubs', unread: false, role: 'all' },
        ],
    });

    /** Generate a unique, opaque QR verification token (never encodes sensitive PII). */
    const generateUniqueQrToken = (participants = []) => {
        const existing = new Set(participants.map((p) => p.qr?.token).filter(Boolean));
        const chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        const makeSegment = () => {
            const bytes = new Uint8Array(4);
            if (window.crypto && window.crypto.getRandomValues) {
                window.crypto.getRandomValues(bytes);
            } else {
                for (let i = 0; i < 4; i++) bytes[i] = Math.floor(Math.random() * 256);
            }
            return [...bytes].map((b) => chars[b % chars.length]).join('');
        };
        let token = '';
        do {
            token = `LCQR-${makeSegment()}-${makeSegment()}-${makeSegment()}`;
        } while (existing.has(token));
        return token;
    };

    /** Backfill venue, schedule, checkinStatus, and default check-in names on older stored activities. */
    const normalizeActivities = (list, defaults) => {
        const defaultById = Object.fromEntries(defaults.map((a) => [a.id, a]));
        const legacyNames = new Set(['Activity A', 'Activity B', 'Activity C', 'Activity D']);
        return list.map((a) => {
            const fallback = defaultById[a.id];
            const shouldUpgradeName = fallback && !a.venue && legacyNames.has(a.name);
            return {
                ...a,
                name: shouldUpgradeName ? fallback.name : a.name,
                description: shouldUpgradeName ? fallback.description : a.description,
                venue: a.venue || fallback?.venue || 'Venue TBA',
                schedule: a.schedule || fallback?.schedule || 'Schedule TBA',
                checkinStatus: a.checkinStatus || fallback?.checkinStatus || 'Active',
                requireApprovedPayment: typeof a.requireApprovedPayment === 'boolean' ? a.requireApprovedPayment : true,
            };
        });
    };

    /** Backfill qr, emailConfirmation, and registeredActivityIds on older stored mock participant records. */
    const normalizeParticipants = (list, defaults) => {
        const defaultById = Object.fromEntries(defaults.map((p) => [p.id, p]));
        return list.map((p) => {
            const fallback = defaultById[p.id];
            const isApproved = p.paymentStatus === 'Approved';
            const qr = p.qr || (fallback?.qr ? { ...fallback.qr } : (isApproved
                ? { token: generateUniqueQrToken(list), status: 'Generated', generatedAt: p.registeredAt }
                : { token: null, status: 'Not Generated', generatedAt: null }));
            const emailConfirmation = p.emailConfirmation || (fallback?.emailConfirmation ? { ...fallback.emailConfirmation } : {
                status: 'Pending',
                sentAt: null,
                note: null,
            });
            const registeredActivityIds = Array.isArray(p.registeredActivityIds) && p.registeredActivityIds.length
                ? [...new Set([p.activityId, ...p.registeredActivityIds].filter(Boolean))]
                : (fallback?.registeredActivityIds ? [...fallback.registeredActivityIds] : [p.activityId].filter(Boolean));
            return { ...p, qr, emailConfirmation, registeredActivityIds };
        });
    };

    const loadData = () => {
        try {
            const raw = localStorage.getItem(DATA_KEY);
            if (!raw) {
                const seeded = seedData();
                localStorage.setItem(DATA_KEY, JSON.stringify(seeded));
                return seeded;
            }
            const parsed = JSON.parse(raw);
            if (!parsed || typeof parsed !== 'object') {
                return seedData();
            }
            const defaults = seedData();
            const activities = Array.isArray(parsed.activities)
                ? normalizeActivities(parsed.activities, defaults.activities)
                : defaults.activities;
            const participants = Array.isArray(parsed.participants)
                ? normalizeParticipants(parsed.participants, defaults.participants)
                : defaults.participants;
            const parsedTickets = parsed.tickets || {};
            const hasNewTicketModel = Array.isArray(parsedTickets.councilRanges) && Array.isArray(parsedTickets.individualAssignments);
            const tickets = hasNewTicketModel
                ? { ...defaults.tickets, ...parsedTickets }
                : defaults.tickets;
            return {
                ...defaults,
                ...parsed,
                activities,
                participants,
                tickets,
                attendanceRecords: Array.isArray(parsed.attendanceRecords) ? parsed.attendanceRecords : defaults.attendanceRecords,
                notifications: Array.isArray(parsed.notifications) ? parsed.notifications : defaults.notifications,
                activityFeed: Array.isArray(parsed.activityFeed) ? parsed.activityFeed : defaults.activityFeed,
                scanLog: Array.isArray(parsed.scanLog) ? parsed.scanLog : defaults.scanLog,
            };
        } catch {
            return seedData();
        }
    };

    const saveData = (data) => {
        try {
            localStorage.setItem(DATA_KEY, JSON.stringify(data));
        } catch {
            // Ignore storage quota errors in demo mode
        }
    };

    const resetData = () => {
        const seeded = seedData();
        saveData(seeded);
        return seeded;
    };

    const getSession = () => {
        try {
            const raw = localStorage.getItem(SESSION_KEY);
            return raw ? JSON.parse(raw) : null;
        } catch {
            return null;
        }
    };

    const setSession = (roleOrUser) => {
        const user = typeof roleOrUser === 'string'
            ? (DEMO_ACCOUNTS[roleOrUser] || DEMO_ACCOUNTS.admin)
            : roleOrUser;
        localStorage.setItem(SESSION_KEY, JSON.stringify(user));
        document.documentElement.dataset.portalRole = user.role;
        return user;
    };

    const clearSession = () => {
        localStorage.removeItem(SESSION_KEY);
    };

    const escapeHtml = (value) => String(value ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');

    const formatNumber = (num) => new Intl.NumberFormat('en-US').format(Number(num) || 0);
    const formatCurrency = (num) => `₱${formatNumber(num)}`;

    const toast = (message, tone = 'default') => {
        const container = document.getElementById('portal-toasts');
        if (!container) return;
        const el = document.createElement('div');
        el.className = `p-toast${tone !== 'default' ? ` p-toast--${tone}` : ''}`;
        el.textContent = message;
        container.appendChild(el);
        window.setTimeout(() => {
            el.style.opacity = '0';
            el.style.transform = 'translateY(8px)';
            el.style.transition = 'opacity 0.2s, transform 0.2s';
            window.setTimeout(() => el.remove(), 220);
        }, 3200);
    };

    const downloadCsv = (filename, headers, rows) => {
        const esc = (v) => `"${String(v ?? '').replace(/"/g, '""')}"`;
        const csv = [headers.map(esc).join(','), ...rows.map((r) => r.map(esc).join(','))].join('\n');
        const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
        const url = URL.createObjectURL(blob);
        const link = document.createElement('a');
        link.href = url;
        link.download = filename;
        document.body.appendChild(link);
        link.click();
        link.remove();
        URL.revokeObjectURL(url);
    };

    const statusBadge = (status) => {
        const map = {
            Approved: 'green',
            Active: 'green',
            Attended: 'green',
            Present: 'green',
            Verified: 'green',
            Sent: 'green',
            Paid: 'green',
            Delivered: 'green',
            Released: 'green',
            'Fully Distributed': 'green',
            Open: 'green',
            Completed: 'blue',
            Upcoming: 'yellow',
            'Not Yet Attended': 'yellow',
            'Checked In': 'green',
            Assigned: 'blue',
            Generated: 'blue',
            'Payment Submitted': 'blue',
            'Already Scanned': 'blue',
            'Already Checked In': 'yellow',
            'Partially Distributed': 'blue',
            'Partially Released': 'blue',
            Council: 'blue',
            Pending: 'yellow',
            Unpaid: 'yellow',
            'Payment Pending': 'yellow',
            'Limited Slots': 'yellow',
            'Not Checked In': 'muted',
            'Not Yet Checked In': 'muted',
            'Not Generated': 'muted',
            'Not Yet Released': 'muted',
            Inactive: 'muted',
            Disabled: 'muted',
            Individual: 'yellow',
            Rejected: 'red',
            Cancelled: 'red',
            Failed: 'red',
            Closed: 'red',
            'Not Registered': 'red',
            'Invalid QR Code': 'red',
            'Participant Not Found': 'red',
        };
        const tone = map[status] || 'muted';
        return `<span class="p-badge p-badge--${tone}">${escapeHtml(status)}</span>`;
    };

    const ticketStatus = (assigned, distributed) => {
        if (distributed >= assigned && assigned > 0) return 'Fully Distributed';
        if (distributed > 0) return 'Partially Distributed';
        return 'Active';
    };

    /** Format a 6-digit raffle ticket number (000001–030000). */
    const formatTicketNo = (num) => String(Math.max(0, Number(num) || 0)).padStart(6, '0');

    /** Format a ticket number range (e.g. 000001–005000). */
    const formatTicketRange = (start, end) => `${formatTicketNo(start)}–${formatTicketNo(end)}`;

    /** Check whether two inclusive numeric ranges [a1, a2] and [b1, b2] overlap. */
    const rangesOverlap = (a1, a2, b1, b2) => Number(a1) <= Number(b2) && Number(b1) <= Number(a2);

    /** Deterministic per-ticket verification code (works for 10,000+ tickets without storing arrays). */
    const ticketVerificationCode = (assignmentId, ticketNo) => {
        const seed = `${assignmentId}:${ticketNo}:LIONS2026`;
        let hash = 2166136261;
        for (let i = 0; i < seed.length; i++) {
            hash ^= seed.charCodeAt(i);
            hash = Math.imul(hash, 16777619);
        }
        const suffix = ((hash >>> 0).toString(36).toUpperCase()).padStart(6, '0').slice(0, 6);
        return `LCR-${formatTicketNo(ticketNo)}-${suffix}`;
    };

    /** Compute consistent raffle ticket inventory statistics for Admin or a specific Council. */
    const computeTicketStats = (data, role = 'admin', councilName = null) => {
        const tickets = data.tickets || {};
        const totalPool = Number(tickets.totalPool) || 30000;
        const councilRanges = tickets.councilRanges || [];
        const allAssignments = tickets.individualAssignments || [];
        const activeAssignments = allAssignments.filter((a) => a.assignmentStatus === 'Assigned');

        if (role === 'council' && councilName) {
            const myRanges = councilRanges.filter((r) => r.council === councilName);
            const totalAllocated = myRanges.reduce((s, r) => s + (r.endNumber - r.startNumber + 1), 0);
            const myAssignments = activeAssignments.filter((a) => a.council === councilName);
            const assigned = myAssignments.reduce((s, a) => s + Number(a.quantity || 0), 0);
            const paid = myAssignments.filter((a) => a.paymentStatus === 'Paid').reduce((s, a) => s + Number(a.quantity || 0), 0);
            const unpaid = Math.max(0, assigned - paid);
            const physicalReleased = myAssignments.reduce((s, a) => s + Number(a.physicalReleasedQty || 0), 0);
            const available = Math.max(0, totalAllocated - assigned);
            const canApprovePayments = myRanges.some((r) => Boolean(r.canApprovePayments));
            return {
                total: totalAllocated,
                allocated: totalAllocated,
                assigned,
                available,
                paid,
                unpaid,
                physicalReleased,
                myRanges,
                canApprovePayments,
                scopedAssignments: allAssignments.filter((a) => a.council === councilName),
            };
        }

        const allocated = councilRanges.reduce((s, r) => s + (r.endNumber - r.startNumber + 1), 0);
        const directAdminAssigned = activeAssignments.filter((a) => !a.council).reduce((s, a) => s + Number(a.quantity || 0), 0);
        const assigned = activeAssignments.reduce((s, a) => s + Number(a.quantity || 0), 0);
        const paid = activeAssignments.filter((a) => a.paymentStatus === 'Paid').reduce((s, a) => s + Number(a.quantity || 0), 0);
        const unpaid = Math.max(0, assigned - paid);
        const physicalReleased = activeAssignments.reduce((s, a) => s + Number(a.physicalReleasedQty || 0), 0);
        // Available in organization inventory = totalPool minus council-allocated ranges minus direct admin assignments
        const available = Math.max(0, totalPool - allocated - directAdminAssigned);
        return {
            total: totalPool,
            allocated,
            assigned,
            available,
            paid,
            unpaid,
            physicalReleased,
            directAdminAssigned,
            myRanges: councilRanges,
            canApprovePayments: true,
            scopedAssignments: allAssignments,
        };
    };

    /** Return unique array of activity IDs a participant is registered for. */
    const getParticipantActivities = (participant) => {
        if (!participant) return [];
        const raw = Array.isArray(participant.registeredActivityIds) && participant.registeredActivityIds.length
            ? [participant.activityId, ...participant.registeredActivityIds]
            : [participant.activityId];
        return [...new Set(raw.filter(Boolean))];
    };

    /** Find an existing activity-specific attendance record for (participantId, activityId). */
    const getActivityAttendance = (data, participantId, activityId) => (
        (data.attendanceRecords || []).find(
            (r) => r.participantId === participantId && r.activityId === activityId,
        ) || null
    );

    /** Compute per-activity and overall attendance stats (independent per activity & venue). */
    const computeActivityCheckinStats = (data) => {
        const activities = data.activities || [];
        const participants = data.participants || [];
        const records = data.attendanceRecords || [];

        const perActivity = activities.map((act) => {
            const expectedParticipants = participants.filter((p) => getParticipantActivities(p).includes(act.id));
            const checkedInRecords = records.filter((r) => r.activityId === act.id);
            const expected = expectedParticipants.length;
            const checkedIn = checkedInRecords.length;
            const remaining = Math.max(0, expected - checkedIn);
            const rate = expected > 0 ? Math.min(100, Number(((checkedIn / expected) * 100).toFixed(1))) : 0;
            return {
                activity: act,
                expected,
                checkedIn,
                remaining,
                rate,
            };
        });

        const totalActivities = activities.length;
        const totalExpected = perActivity.reduce((s, item) => s + item.expected, 0);
        const totalCheckedIn = perActivity.reduce((s, item) => s + item.checkedIn, 0);
        const overallRate = totalExpected > 0 ? Math.min(100, Number(((totalCheckedIn / totalExpected) * 100).toFixed(1))) : 0;

        return {
            perActivity,
            totalActivities,
            totalExpected,
            totalCheckedIn,
            overallRate,
        };
    };

    window.LionsPortal = {
        DATA_KEY,
        SESSION_KEY,
        DEMO_ACCOUNTS,
        loadData,
        saveData,
        resetData,
        getSession,
        setSession,
        clearSession,
        escapeHtml,
        formatNumber,
        formatCurrency,
        toast,
        downloadCsv,
        statusBadge,
        ticketStatus,
        formatTicketNo,
        formatTicketRange,
        rangesOverlap,
        ticketVerificationCode,
        computeTicketStats,
        getParticipantActivities,
        getActivityAttendance,
        computeActivityCheckinStats,
        generateUniqueQrToken,
    };
})();
