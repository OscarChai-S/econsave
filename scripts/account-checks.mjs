import assert from 'node:assert/strict';
import { readFileSync, readdirSync } from 'node:fs';
import path from 'node:path';
import { spawnSync } from 'node:child_process';

export function verifyAccountMigration({ schema, root, query, check, upgradeDatabase, database }) {
    const previous = schema
        .replace(/^\s*email_verified_at DATETIME NULL,\r?\n/m, '')
        .replace(/CREATE TABLE (?:email_verification_tokens|login_attempts|product_images|customer_reviews) \([\s\S]*?;\r?\n/g, '')
        .replace(/^\s*username\s+VARCHAR\(32\).*?\r?\n/m, '')
        .replace(/^\s*contact_email\s+VARCHAR\(120\) NULL,\r?\n/m, '')
        .replace(/^\s*must_change_password\s+TINYINT\(1\).*?\r?\n/m, '')
        .replace(/^\s*temporary_password_expires_at\s+DATETIME NULL,\r?\n/m, '')
        .replace(/,\r?\n\s*UNIQUE KEY users_username \(username\)/m, '')
        .replace(/email\s+VARCHAR\(120\) NULL UNIQUE/, 'email VARCHAR(120) NOT NULL UNIQUE')
        .replace(/^\s*purpose ENUM\('customer','owner_admin'\).*?\r?\n/m, '')
        .replace(/CREATE TABLE vendor_applications \([\s\S]*?;\r?\n/m, '')
        .replace(/CREATE TABLE account_recovery_requests \([\s\S]*?;\r?\n/m, '')
        .replace(/CREATE TABLE account_security_events \([\s\S]*?;\r?\n/m, '');
    assert.notEqual(previous, schema);
    query(previous.replaceAll('econsave_db', upgradeDatabase), [], 'script');
    query(`INSERT INTO ${upgradeDatabase}.users (full_name,email,phone,password_hash,role,profile_photo) VALUES
        ('Legacy Member','legacy-member@example.test','0123456789','fixture-hash','customer','kept.png'),
        ('Legacy Staff','legacy-staff@example.test','0123456789','fixture-hash','staff',NULL)`);
    query(`INSERT INTO ${upgradeDatabase}.cart_items (user_id,product_id,qty) VALUES (1,1,2)`);
    const migration = readFileSync(path.join(root, 'database/migrations/010_revise_account_identity_and_provisioning.sql'), 'utf8');
    query(migration.replaceAll('econsave_db', upgradeDatabase), [], 'script');
    const customerMigration = readFileSync(path.join(root, 'database/migrations/011_add_customer_features.sql'), 'utf8');
    query(customerMigration.replaceAll('econsave_db', upgradeDatabase), [], 'script');
    const guestMigration = readFileSync(path.join(root, 'database/migrations/012_allow_guest_vendor_applications.sql'), 'utf8');
    query(guestMigration.replaceAll('econsave_db', upgradeDatabase), [], 'script');
    const normalizedSchema = definition => {
        const lines = definition.replace(/ AUTO_INCREMENT=\d+/g, '').split('\n');
        const uniqueIndexes = lines.filter(line => line.startsWith('  UNIQUE KEY ')).sort();
        return lines.map(line => line.startsWith('  UNIQUE KEY ') ? uniqueIndexes.shift() : line).join('\n');
    };
    for (const table of ['users', 'vendor_applications', 'account_recovery_requests', 'account_security_events', 'password_reset_tokens']) {
        const fresh = query(`SHOW CREATE TABLE ${database}.${table}`)[0]['Create Table'];
        const upgraded = query(`SHOW CREATE TABLE ${upgradeDatabase}.${table}`)[0]['Create Table'];
        check(normalizedSchema(fresh) === normalizedSchema(upgraded),
            `account migrations match fresh ${table} structure`);
    }
    const users = query(`SELECT * FROM ${upgradeDatabase}.users ORDER BY id`);
    check(users[0].username === 'user_1' && users[1].username === 'user_2'
        && users[0].email === 'legacy-member@example.test' && users[0].profile_photo === 'kept.png',
    'upgrade assigns unique usernames while retaining customer identity and photo');
    check(users[1].email === null && users[1].contact_email === 'legacy-staff@example.test'
        && users[1].password_hash === 'fixture-hash' && users[1].role === 'staff',
    'upgrade preserves privileged identity and moves its email to contact metadata');
    check(Number(query(`SELECT qty FROM ${upgradeDatabase}.cart_items WHERE user_id=1 AND product_id=1`)[0].qty) === 2,
        'account upgrade preserves existing cart relationships');
}

export async function verifyAccountFlows(context) {
    const { Client, query, check, messages, roles, member, memberId, suffix, temporary, resetLink, serverOutput, php, root, environment } = context;
    const admin = roles.admin.client;
    const basePassword = 'VerifyBasic7!';
    async function directResetData(userId) {
        const detail = await admin.request(`/admin/user/${userId}`);
        const guard = detail.text.match(/name="reset_guard" value="([a-f0-9]+)"/)?.[1];
        assert.ok(guard);
        return { id: String(userId), identity_verified: '1', reset_guard: guard,
            review_note: 'Verified in person using established onboarding details.', admin_password: basePassword };
    }
    const applicant = new Client();
    const publicUsername = `public_${suffix}`;
    await applicant.request('/auth/register');
    const injected = await applicant.request('/auth/register', {
        username: `  ${publicUsername.toUpperCase()}  `, full_name: 'Public Applicant',
        email: `public-${suffix}@example.test`, phone: '0123456789', password: basePassword,
        confirm_password: basePassword, role: 'admin', account_type: 'vendor', status: 'active',
        store_name: 'Injected Store', business_reg_no: '999999999999',
    });
    check(injected.status === 302 && query('SELECT * FROM users WHERE username = ?', [publicUsername]).length === 0,
        'public role injection creates no account before verification');
    const signupToken = messages.at(-1)?.match(/account\/verify\?token=([a-f0-9]{64})/)?.[1];
    assert.ok(signupToken);
    await applicant.request(`/account/verify?token=${signupToken}`);
    await applicant.request('/account/verify');
    check((await applicant.request('/account/verify', {})).text.includes('Email verified.'), 'public applicant completes account creation before normal login');
    const publicUser = query('SELECT * FROM users WHERE username = ?', [publicUsername])[0];
    check(publicUser.role === 'customer' && publicUser.store_name === null, 'public role injection cannot create privileged accounts');
    check(publicUser.username === publicUsername, 'registration trims and lowercases usernames');
    check((await applicant.login(publicUsername.toUpperCase())).status === 302, 'customers can log in by case-insensitive username');
    const duplicate = new Client();
    await duplicate.request('/auth/register');
    const duplicateResult = await duplicate.request('/auth/register', {
        username: roles.staff.username.toUpperCase(), full_name: 'Duplicate Member',
        email: `duplicate-${suffix}@example.test`, phone: '0123456789', password: basePassword, confirm_password: basePassword,
    });
    check(duplicateResult.status === 200 && duplicateResult.text.includes('username is already in use'),
        'username uniqueness spans roles and casing');
    for (const role of ['vendor', 'staff', 'admin']) {
        const legacyEmail = new Client();
        check((await legacyEmail.login(roles[role].email)).status === 200
            && (await legacyEmail.request('/account')).status === 302,
        `${role} cannot log in by email even when its legacy email field is populated`);
        check((await legacyEmail.request('/auth/login', { identifier: `missing-${role}`, password: basePassword })).text.includes('Incorrect username/email or password.'),
            `${role} email denial uses generic authentication feedback`);
    }
    const applicationData = {
        store_name: 'Approved Application Store', business_reg_no: '203001012345',
        contact_name: 'Application Owner', contact_phone: '+60 11-2345 6789', contact_email: '',
        delivery_method: 'handoff', applicant_user_id: String(roles.admin.id), role: 'admin',
    };
    const originalOrders = query('SELECT COUNT(*) AS total FROM orders WHERE user_id = ?', [memberId])[0].total;
    check((await member.request('/vendor/apply', applicationData)).status === 302, 'authenticated customer submits vendor application without email');
    const application = query('SELECT * FROM vendor_applications WHERE applicant_user_id = ?', [memberId])[0];
    check(application.status === 'submitted' && application.vendor_user_id === null
        && Number(application.applicant_user_id) === memberId, 'application identity comes from the session and creates no vendor account');
    check(application.contact_phone === '+601123456789', 'formatted application mobiles are normalized without dropping digits');
    check((await member.request('/vendor/apply', applicationData)).status === 302
        && Number(query('SELECT COUNT(*) AS total FROM vendor_applications WHERE applicant_user_id = ?', [memberId])[0].total) === 1,
    'duplicate customer submissions retain one application');
    check(!(await applicant.request('/vendor/application')).text.includes('Approved Application Store'),
        'customers cannot inspect another application');
    for (const client of [member, roles.staff.client, roles.vendor.client]) {
        check((await client.request(`/admin/vendor_application/${application.id}`)).status === 403
            && (await client.request('/admin/vendor_application_review', { id: String(application.id), action: 'approve' })).status === 403,
        'non-administrator cannot inspect or approve vendor applications');
    }
    const issuedUsername = `issued_vendor_${suffix}`;
    const review = { id: String(application.id), action: 'approve', username: issuedUsername, delivery_method: 'handoff', admin_password: basePassword };
    const wrongApproval = await admin.request('/admin/vendor_application_review', { ...review, admin_password: 'WrongPassword8!' });
    check(wrongApproval.status === 200 && !query('SELECT id FROM users WHERE username = ?', [issuedUsername]).length,
        'vendor provisioning requires current administrator password');
    const secondReviewer = new Client();
    await secondReviewer.login(roles.admin.username);
    const approvals = await Promise.all([admin.request('/admin/vendor_application_review', review), secondReviewer.request('/admin/vendor_application_review', review)]);
    const handoff = approvals.find(result => result.text.includes('data-temporary-password'));
    assert.ok(handoff);
    const vendorTemporary = handoff.text.match(/data-temporary-password>([^<]+)</)[1];
    const issued = query('SELECT * FROM users WHERE username = ?', [issuedUsername])[0];
    check(approvals.filter(result => result.text.includes('data-temporary-password')).length === 1
        && Number(query('SELECT COUNT(*) AS total FROM users WHERE username = ?', [issuedUsername])[0].total) === 1,
    'concurrent and replayed approvals issue exactly one vendor account and one handoff');
    check(issued.role === 'vendor' && issued.email === null && Number(issued.must_change_password) === 1
        && handoff.headers.get('cache-control') === 'no-store' && issued.password_hash !== vendorTemporary,
    'vendor credentials are hashed, temporary and returned without caching');
    check(query('SELECT role FROM users WHERE id = ?', [memberId])[0].role === 'customer'
        && query('SELECT COUNT(*) AS total FROM orders WHERE user_id = ?', [memberId])[0].total === originalOrders,
    'vendor approval preserves the customer identity and purchase history');
    const issuedClient = new Client();
    const firstLogin = await issuedClient.login(issuedUsername, vendorTemporary);
    check(firstLogin.headers.get('location').endsWith('/auth/change_password'), 'temporary vendor login requires immediate password change');
    check((await issuedClient.request('/vendor')).headers.get('location').endsWith('/auth/change_password')
        && (await issuedClient.request('/admin/users')).headers.get('location').endsWith('/auth/change_password'),
    'temporary sessions cannot reach operational pages or member details');
    check((await issuedClient.request('/sell', { action: 'publish' })).status === 403,
        'temporary sessions cannot bypass restrictions with direct POST requests');
    await issuedClient.request('/auth/change_password');
    check((await issuedClient.request('/auth/change_password', { current_password: vendorTemporary, password: vendorTemporary, confirm_password: vendorTemporary })).status === 200
        && Number(query('SELECT must_change_password FROM users WHERE id = ?', [issued.id])[0].must_change_password) === 1,
    'first login requires a different password');
    check((await issuedClient.request('/auth/change_password', { current_password: vendorTemporary, password: 'VendorPermanent8!', confirm_password: 'VendorPermanent8!' })).status === 302,
        'first-login password change completes');
    check((await issuedClient.login(issuedUsername, vendorTemporary)).status === 200
        && (await issuedClient.login(issuedUsername, 'VendorPermanent8!')).status === 302
        && (await issuedClient.request('/vendor')).status === 200,
    'only the permanent vendor password grants normal access');
    const duplicateBusiness = await applicant.request('/vendor/apply', applicationData);
    check(duplicateBusiness.text.includes('business is already associated')
        && !query('SELECT id FROM vendor_applications WHERE applicant_user_id = ?', [publicUser.id]).length,
    'duplicate business applications cannot silently claim an existing application');
    const rejectedData = { ...applicationData, store_name: 'Rejected Application Store', business_reg_no: '203001012346' };
    await applicant.request('/vendor/apply', rejectedData);
    const rejected = query('SELECT * FROM vendor_applications WHERE applicant_user_id = ?', [publicUser.id])[0];
    await admin.request('/admin/vendor_application_review', { id: String(rejected.id), action: 'reject', admin_password: basePassword, review_note: 'Business verification was incomplete.' });
    const beforeRejectedApproval = Number(query("SELECT COUNT(*) AS total FROM users WHERE role='vendor'")[0].total);
    await admin.request('/admin/vendor_application_review', { ...review, id: String(rejected.id), username: `rejected_${suffix}` });
    check(Number(query("SELECT COUNT(*) AS total FROM users WHERE role='vendor'")[0].total) === beforeRejectedApproval
        && query('SELECT status FROM vendor_applications WHERE id = ?', [rejected.id])[0].status === 'rejected',
    'rejected applications cannot be approved through a replay');
    await applicant.request('/vendor/apply', rejectedData);
    check(Number(query('SELECT id FROM vendor_applications WHERE applicant_user_id = ?', [publicUser.id])[0].id) === Number(rejected.id)
        && query('SELECT event_type FROM account_security_events WHERE application_id = ?', [rejected.id]).some(event => event.event_type === 'application_resubmitted'),
    'resubmission reuses the application and preserves review history');
    const failedEmailReview = await admin.request('/admin/vendor_application_review', {
        ...review, id: String(rejected.id), delivery_method: 'email', contact_verified: '1', admin_password: 'WrongPassword8!',
    });
    check(/value="email" selected/.test(failedEmailReview.text) && /name="contact_verified" value="1" checked/.test(failedEmailReview.text)
        && !failedEmailReview.text.includes('value="WrongPassword8!"'),
    'failed approval retains delivery choice and contact confirmation without echoing the password');
    await applicant.request('/vendor/application_withdraw', {});
    await admin.request('/admin/vendor_application_review', { ...review, id: String(rejected.id), username: `withdrawn_${suffix}` });
    check(query('SELECT status FROM vendor_applications WHERE id = ?', [rejected.id])[0].status === 'withdrawn',
        'withdrawn applications cannot be approved');
    const staffUsername = `issued_staff_${suffix}`;
    const staffData = { username: staffUsername, full_name: 'Issued Staff', phone: '0123456789', contact_email: '', role: 'staff',
        delivery_method: 'handoff', admin_password: basePassword };
    const staffResult = await admin.request('/admin/users', staffData);
    const staffTemporary = staffResult.text.match(/data-temporary-password>([^<]+)</)?.[1];
    assert.ok(staffTemporary);
    const staff = query('SELECT * FROM users WHERE username = ?', [staffUsername])[0];
    check(staff.email === null && staff.contact_email === null && staff.role === 'staff',
        'staff provisioning requires no mailbox');
    const protectedMemberRole = await admin.request('/admin/user_role', { id: String(memberId), role: 'admin', admin_password: basePassword });
    check(protectedMemberRole.status === 302 && query('SELECT role FROM users WHERE id = ?', [memberId])[0].role === 'customer',
        'customer purchase identity cannot be promoted into a privileged account');
    await admin.request('/admin/user_status', { id: String(roles.admin.id), status: 'suspended', reason: 'Testing sole administrator protection.' });
    await admin.request('/admin/user_role', { id: String(roles.admin.id), role: 'staff', admin_password: basePassword });
    check(query('SELECT role,status FROM users WHERE id = ?', [roles.admin.id])[0].role === 'admin'
        && query('SELECT status FROM users WHERE id = ?', [roles.admin.id])[0].status === 'active',
    'sole administrator cannot suspend or demote its own account');
    const beforeCsrf = Number(query('SELECT COUNT(*) AS total FROM users')[0].total);
    check((await admin.request('/admin/users', { ...staffData, csrf: 'invalid', username: `csrf_${suffix}` })).status === 403
        && Number(query('SELECT COUNT(*) AS total FROM users')[0].total) === beforeCsrf,
    'internal provisioning requires a valid CSRF token');
    const beforeCredentialMail = messages.length;
    const mailData = { ...staffData, username: `mail_staff_${suffix}`, contact_email: 'verified-staff@example.test', delivery_method: 'email' };
    const unconfirmedMail = await admin.request('/admin/users', mailData);
    check(!unconfirmedMail.text.includes('data-temporary-password') && messages.length === beforeCredentialMail
        && !query('SELECT id FROM users WHERE username = ?', [mailData.username]).length,
    'credential email requires an explicitly verified contact');
    const acceptedMail = await admin.request('/admin/users', { ...mailData, contact_verified: '1' });
    check(messages.length === beforeCredentialMail + 1 && messages.at(-1).includes('Your Econsave temporary account credentials')
        && !acceptedMail.text.includes('data-temporary-password')
        && query('SELECT email,contact_email FROM users WHERE username = ?', [mailData.username])[0].email === null,
    'configured SMTP captures one-time credentials to contact email without enabling email login');
    const mailTemporary = messages.at(-1).match(/Temporary password: ([^\r\n]+)/)?.[1];
    assert.ok(mailTemporary);
    check((await new Client().login(mailData.contact_email, mailTemporary)).status === 200
        && (await new Client().login(mailData.username, mailTemporary)).headers.get('location').endsWith('/auth/change_password'),
    'emailed internal credentials still require username and first-login password change');
    query('UPDATE users SET temporary_password_expires_at = UTC_TIMESTAMP() - INTERVAL 1 SECOND WHERE id = ?', [staff.id]);
    const staffClient = new Client();
    check((await staffClient.login(staffUsername, staffTemporary)).status === 200
        && (await staffClient.request('/staff')).status === 302, 'expired temporary passwords cannot start an authenticated session');
    for (const client of [member, roles.vendor.client, roles.staff.client]) {
        check((await client.request('/admin/user_reset', { id: String(staff.id), identity_verified: '1', review_note: 'Verified using established staff contact.', admin_password: basePassword })).status === 403,
            'non-administrators cannot reset another account');
    }
    const help = new Client();
    await help.request('/auth/account_help');
    const knownHelp = await help.request('/auth/account_help', { username: staffUsername, contact_phone: '+60 11-2345 6789', message: 'Please arrange an in-person identity review.' });
    const unknownHelp = await help.request('/auth/account_help', { username: `unknown_${suffix}`, message: 'Please arrange an in-person identity review.' });
    check(knownHelp.text.includes('If an eligible account matches') && unknownHelp.text.includes('If an eligible account matches'),
        'username access requests have generic responses and require no email');
    const request = query('SELECT * FROM account_recovery_requests WHERE claimed_username = ?', [staffUsername])[0];
    check(request.contact_phone === '+601123456789', 'formatted recovery contact mobiles retain every digit');
    const requestReview = { id: String(request.id), action: 'reset', identity_verified: '1',
        review_note: 'Verified in person against established staff onboarding.', admin_password: basePassword };
    const unverified = await admin.request('/admin/recovery_request_review', { ...requestReview, identity_verified: '0' });
    check(!unverified.text.includes('data-temporary-password')
        && query('SELECT status FROM account_recovery_requests WHERE id = ?', [request.id])[0].status === 'submitted',
    'knowing a username or submitting a request does not authorize reset');
    const reset = await admin.request('/admin/recovery_request_review', requestReview);
    const resetTemporary = reset.text.match(/data-temporary-password>([^<]+)</)?.[1];
    assert.ok(resetTemporary);
    check(query('SELECT status FROM account_recovery_requests WHERE id = ?', [request.id])[0].status === 'completed'
        && !(await admin.request('/admin/recovery_request_review', requestReview)).text.includes('data-temporary-password'),
    'verified administrator reset consumes the reviewed request once');
    check((await staffClient.login(staffUsername, staffTemporary)).status === 200
        && (await staffClient.login(staffUsername, resetTemporary)).headers.get('location').endsWith('/auth/change_password'),
    'managed reset replaces old credentials with a restricted temporary password');
    await staffClient.request('/auth/change_password');
    await staffClient.request('/auth/change_password', { current_password: resetTemporary, password: 'StaffPermanent8!', confirm_password: 'StaffPermanent8!' });
    await staffClient.login(staffUsername, 'StaffPermanent8!');
    const secondResetData = await directResetData(staff.id);
    const secondReset = await admin.request('/admin/user_reset', secondResetData);
    check(secondReset.text.includes('data-temporary-password') && (await staffClient.request('/staff')).status === 302,
        'administrator reset invalidates existing authenticated sessions');
    const resetHash = query('SELECT password_hash FROM users WHERE id = ?', [staff.id])[0].password_hash;
    check(!(await admin.request('/admin/user_reset', secondResetData)).text.includes('data-temporary-password')
        && query('SELECT password_hash FROM users WHERE id = ?', [staff.id])[0].password_hash === resetHash,
    'replaying a direct reset cannot replace already handed-out credentials');
    query("UPDATE users SET status = 'suspended' WHERE id = ?", [staff.id]);
    const suspendedReset = await admin.request('/admin/user_reset', await directResetData(staff.id));
    check(!suspendedReset.text.includes('data-temporary-password') && query('SELECT status FROM users WHERE id = ?', [staff.id])[0].status === 'suspended',
        'administrator recovery cannot reactivate suspended accounts');
    check(!serverOutput().includes(vendorTemporary) && !serverOutput().includes(staffTemporary)
        && !readdirSync(temporary).filter(name => name.startsWith('sess_')).some(name => {
            const contents = readFileSync(path.join(temporary, name), 'utf8');
            return contents.includes(vendorTemporary) || contents.includes(staffTemporary) || contents.includes(resetTemporary);
        }), 'temporary passwords are absent from application output logs and session files');
    const shoppingProduct = query("SELECT id FROM products WHERE status='live' AND stock >= 5 ORDER BY id LIMIT 1")[0].id;
    const guest = new Client();
    await guest.request('/auth/login');
    assert.equal((await guest.request('/cart/add', { id: String(shoppingProduct), qty: '2' })).status, 302);
    const privilegedCartBefore = query('SELECT * FROM cart_items WHERE user_id = ?', [roles.staff.id]).length;
    await guest.login(roles.staff.username);
    await guest.request('/staff');
    check(query('SELECT * FROM cart_items WHERE user_id = ?', [roles.staff.id]).length === privilegedCartBefore,
        'privileged login cannot absorb a guest shopping basket');
    await guest.request('/auth/logout');
    await guest.request('/cart');
    const restoredGuest = await guest.request('/cart/update', {}, { headers: { Accept: 'application/json' } });
    assert.equal(restoredGuest.status, 200);
    assert.ok(restoredGuest.headers.get('content-type').includes('application/json'));
    check(JSON.parse(restoredGuest.text).items.some(item => Number(item.id) === Number(shoppingProduct) && Number(item.qty) === 2),
        'guest basket returns after signing out of a privileged account');
    const customerReset = await admin.request('/admin/user_reset', await directResetData(publicUser.id));
    const customerTemporary = customerReset.text.match(/data-temporary-password>([^<]+)</)?.[1];
    assert.ok(customerTemporary);
    const temporaryCustomer = new Client();
    await temporaryCustomer.request('/auth/login');
    assert.equal((await temporaryCustomer.request('/cart/add', { id: String(shoppingProduct), qty: '3' })).status, 302);
    await temporaryCustomer.request('/favorites/update', { id: String(shoppingProduct), favorite: '1' });
    await temporaryCustomer.login(publicUsername, customerTemporary);
    check(!query('SELECT * FROM cart_items WHERE user_id = ?', [publicUser.id]).length,
        'temporary customer login defers guest-basket merging until password change');
    await temporaryCustomer.request('/auth/change_password');
    await temporaryCustomer.request('/auth/change_password', { current_password: customerTemporary, password: 'CustomerPermanent8!', confirm_password: 'CustomerPermanent8!' });
    await temporaryCustomer.login(publicUsername, 'CustomerPermanent8!');
    await temporaryCustomer.request('/account');
    check(Number(query('SELECT qty FROM cart_items WHERE user_id = ? AND product_id = ?', [publicUser.id, shoppingProduct])[0]?.qty) === 3
        && query('SELECT * FROM favorite_items WHERE user_id = ? AND product_id = ?', [publicUser.id, shoppingProduct]).length === 1,
    'guest basket and favorites survive mandatory password change and merge exactly once');
    for (let index = 0; index < 3; index++) await help.request('/auth/account_help', { username: `absent_${index}`, message: 'Please arrange an in-person identity review.' });
    check((await help.request('/auth/account_help', { username: staffUsername, message: 'Please arrange an in-person identity review.' })).text.includes('Too many requests'),
        'managed recovery throttles the sixth request');
    const ownerRecovery = new Client();
    await ownerRecovery.request('/auth/owner_recovery');
    const beforeOwner = messages.length;
    await ownerRecovery.request('/auth/owner_recovery', { email: 'attacker@example.test', username: staffUsername });
    check(messages.length === beforeOwner + 1 && messages.at(-1).includes('verify-owner@example.test')
        && !messages.at(-1).includes('attacker@example.test'), 'owner recovery sends only to the configured owner address');
    const repeatedOwner = await ownerRecovery.request('/auth/owner_recovery', {});
    check(repeatedOwner.status === 429 && repeatedOwner.headers.get('retry-after') === '60'
        && messages.length === beforeOwner + 1, 'owner recovery shares the reset email cooldown');
    const ownerToken = messages.at(-1).match(/token=([a-f0-9]{64})/)?.[1];
    assert.ok(ownerToken);
    query("UPDATE password_reset_tokens SET purpose = 'customer' WHERE user_id = ?", [roles.admin.id]);
    check((await resetLink(new Client(), ownerToken)).text.includes('expired or has already been used'),
        'customer-purpose reset tokens cannot recover administrator accounts');
    query("UPDATE password_reset_tokens SET purpose = 'owner_admin' WHERE user_id = ?", [roles.admin.id]);
    const ownerReset = new Client();
    await resetLink(ownerReset, ownerToken);
    check((await ownerReset.request('/auth/reset', { password: 'OwnerPermanent8!', confirm_password: 'OwnerPermanent8!' })).status === 302
        && (await resetLink(new Client(), ownerToken)).text.includes('expired or has already been used'),
    'configured owner recovery is single-use and resets the owner account');
    check((await new Client().login(roles.admin.email, 'OwnerPermanent8!')).status === 200
        && (await new Client().login(roles.admin.username, 'OwnerPermanent8!')).status === 302,
    'owner recovery does not enable administrator email login');
    const ownerHash = query('SELECT password_hash FROM users WHERE id = ?', [roles.admin.id])[0].password_hash;
    const wrongConfirmation = spawnSync(php, [path.join(root, 'scripts/recover-admin.php')], {
        env: environment, input: 'incorrect-confirmation\n', encoding: 'utf8', windowsHide: true,
    });
    check(wrongConfirmation.status === 1
        && query('SELECT password_hash FROM users WHERE id = ?', [roles.admin.id])[0].password_hash === ownerHash,
    'owner CLI refuses wrong confirmation without changing credentials');
    const missingOwner = spawnSync(php, [path.join(root, 'scripts/recover-admin.php')], {
        env: { ...environment, ECONSAVE_OWNER_ADMIN_ID: '0' }, encoding: 'utf8', windowsHide: true,
    });
    check(missingOwner.status === 1 && missingOwner.stderr.includes('Configure ECONSAVE_OWNER_ADMIN_ID'),
        'owner CLI requires explicit owner configuration');
    const localRecovery = spawnSync(php, [path.join(root, 'scripts/recover-admin.php')], {
        env: environment, input: roles.admin.username + '\n', encoding: 'utf8', windowsHide: true,
    });
    const localTemporary = localRecovery.stdout.match(/Temporary password: ([^\r\n]+)/)?.[1];
    check(localRecovery.status === 0 && !!localTemporary
        && query("SELECT * FROM account_security_events WHERE target_user_id = ? AND reason = 'Owner-controlled local CLI recovery'", [roles.admin.id]).length === 1,
    'owner-controlled local CLI issues an audited temporary credential');
    check((await new Client().login(roles.admin.username, localTemporary)).headers.get('location').endsWith('/auth/change_password'),
        'local owner recovery requires first-login password change');
    messages.length = 0;
    query('DELETE FROM password_reset_tokens');
}
