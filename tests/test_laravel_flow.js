import assert from 'assert';

const BASE_URL = 'http://127.0.0.1:8000/api/v1';

async function testLaravelFlow() {
  console.log('=== Testing Laravel Backend API (Port 8000) ===\n');

  // Test 1: Super Admin Login
  console.log('1. Testing Super Admin Login via Laravel Sanctum...');
  const saRes = await fetch(`${BASE_URL}/auth/login`, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
    body: JSON.stringify({ username: 'admin', password: 'admin123' })
  }).then(r => r.json());

  assert.strictEqual(saRes.success, true, 'Super Admin login failed: ' + JSON.stringify(saRes));
  assert.strictEqual(saRes.user.role, 'super_admin');
  const saToken = saRes.token;
  console.log('✓ Super Admin authenticated with Sanctum Token: ' + saToken.substring(0, 20) + '...');

  // Test 2: Attendant Login
  console.log('\n2. Testing Attendant Login...');
  const attRes = await fetch(`${BASE_URL}/auth/login`, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
    body: JSON.stringify({ username: 'attendant_tagamoa', password: 'station123' })
  }).then(r => r.json());

  assert.strictEqual(attRes.success, true, 'Attendant login failed: ' + JSON.stringify(attRes));
  assert.strictEqual(attRes.user.role, 'attendant');
  const attToken = attRes.token;
  console.log(`✓ Attendant authenticated (Station ID: ${attRes.user.station_id})`);

  await fetch(`${BASE_URL}/worker/shift/start`, {
    method: 'POST',
    headers: {
      'Content-Type': 'application/json',
      'Accept': 'application/json',
      'Authorization': `Bearer ${attToken}`
    },
    body: JSON.stringify({ device_code: 'POS-DEMO-001', opening_cash: 0 })
  }).then(r => r.json());

  // Test 3: NFC Tag Verification (FR-4.1)
  console.log('\n3. Testing FR-4.1: NFC Tag Verification on Laravel...');
  const tagRes = await fetch(`${BASE_URL}/fueling/verify-tag`, {
    method: 'POST',
    headers: {
      'Content-Type': 'application/json',
      'Accept': 'application/json',
      'Authorization': `Bearer ${attToken}`
    },
    body: JSON.stringify({
      tag_uid: 'NFC-424-DNA-001',
      device_code: 'POS-DEMO-001',
      gps_lat: 30.96068,
      gps_lng: 31.24435,
      gps_captured_at: Date.now()
    })
  }).then(r => r.json());

  assert.strictEqual(tagRes.success, true, 'NFC Tag verification failed: ' + JSON.stringify(tagRes));
  assert.strictEqual(tagRes.data.vehicle.plate_number, 'ط س ر 4821');
  assert.strictEqual(tagRes.data.fuel_type.code, 'diesel');
  assert.strictEqual(tagRes.data.fuel_type.is_locked, true);
  console.log(`✓ Vehicle: ${tagRes.data.vehicle.plate_number} | Fuel Locked: ${tagRes.data.fuel_type.name} | Max Liters: ${tagRes.data.max_allowed_liters}`);

  const vehicleId = tagRes.data.vehicle.id;
  const fuelTypeId = tagRes.data.fuel_type.id;
  const driverId = tagRes.data.eligible_drivers[0].id;

  // Unlock driver 1 just in case
  await fetch(`${BASE_URL}/company/drivers/${driverId}/reset-pin?company_id=1`, {
    method: 'PATCH',
    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'Authorization': `Bearer ${saToken}` },
    body: JSON.stringify({ pin: '1234' })
  });

  // Test 4: Fueling Confirm (FR-4.3) with Row-Level Lock & Idempotency Key
  console.log('\n4. Testing FR-4.3: Fueling Confirm with Idempotency Key & ACID Deduction...');
  const idempotencyKey = 'laravel-idem-' + Date.now();
  const liters = 30.0;

  const confirmRes = await fetch(`${BASE_URL}/fueling/confirm`, {
    method: 'POST',
    headers: {
      'Content-Type': 'application/json',
      'Accept': 'application/json',
      'Authorization': `Bearer ${attToken}`
    },
    body: JSON.stringify({
      idempotency_key: idempotencyKey,
      vehicle_id: vehicleId,
      fuel_type_id: fuelTypeId,
      liters: liters,
      driver_id: driverId,
      driver_pin: '1234',
      gps_lat: 30.96068,
      gps_lng: 31.24435,
      gps_captured_at: Date.now(),
      device_id: 'LARAVEL-POS-01'
    })
  }).then(r => r.json());

  assert.strictEqual(confirmRes.success, true, 'Confirm failed: ' + JSON.stringify(confirmRes));
  console.log(`✓ Fueling confirmed on Laravel: Code: ${confirmRes.transaction.transaction_code} | Total: ${confirmRes.transaction.total_amount} EGP | New Balance: ${confirmRes.transaction.balance_after} EGP`);

  // Test 5: Idempotency Key Replay Check
  console.log('\n5. Testing Idempotency Replay on Laravel...');
  const replayRes = await fetch(`${BASE_URL}/fueling/confirm`, {
    method: 'POST',
    headers: {
      'Content-Type': 'application/json',
      'Accept': 'application/json',
      'Authorization': `Bearer ${attToken}`
    },
    body: JSON.stringify({
      idempotency_key: idempotencyKey,
      vehicle_id: vehicleId,
      fuel_type_id: fuelTypeId,
      liters: liters,
      driver_id: driverId,
      driver_pin: '1234'
    })
  }).then(r => r.json());

  assert.strictEqual(replayRes.success, true);
  assert.strictEqual(replayRes.is_idempotent_replay, true);
  console.log('✓ Idempotency protected against duplicate deduction on Laravel!');

  const mismatchedReplayRes = await fetch(`${BASE_URL}/fueling/confirm`, {
    method: 'POST',
    headers: {
      'Content-Type': 'application/json',
      'Accept': 'application/json',
      'Authorization': `Bearer ${attToken}`
    },
    body: JSON.stringify({
      idempotency_key: idempotencyKey,
      vehicle_id: vehicleId,
      fuel_type_id: fuelTypeId,
      liters: liters + 1,
      driver_id: driverId,
      driver_pin: '1234'
    })
  }).then(r => r.json());

  assert.strictEqual(mismatchedReplayRes.success, false);
  assert.strictEqual(mismatchedReplayRes.code, 'IDEMPOTENCY_KEY_REUSED');
  console.log('✓ Reusing a key for a different fueling request is rejected!');

  // Test 6: Verify HTML Documentation endpoint
  console.log('\n6. Testing DOCS HTML Availability...');
  const docsRes = await fetch('http://127.0.0.1:8000/docs.html');
  assert.strictEqual(docsRes.status, 200, 'docs.html must return 200 OK');
  const htmlContent = await docsRes.text();
  assert.ok(htmlContent.includes('PetroFleet API & Architecture Documentation'));
  console.log(`✓ DOCS HTML page is served live at http://127.0.0.1:8000/docs.html (Size: ${htmlContent.length} bytes)`);

  console.log('\n======================================================');
  console.log(' ALL LARAVEL BACKEND & DOCS VERIFICATIONS PASSED! ✓');
  console.log('======================================================\n');
  process.exit(0);
}

testLaravelFlow().catch(err => {
  console.error('\n❌ Laravel Test Failure:', err);
  process.exit(1);
});
