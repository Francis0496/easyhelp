<?php
declare(strict_types=1);
use EasyHelp\Core\{Url, View};

$activeTab = $active_tab ?? 'certificate';
?>
<section class="hero"><div class="eyebrow">Restricted interoperability</div>
<h1>Government agency verification desks</h1>
<p class="lede">Verify civil status, certificate authenticity, and lineage for authorized public-service purposes. Disclosures are strictly minimized, and every attempt is recorded in immutable audit trails.</p></section>

<?php foreach ($errors as $error): ?><div class="alert alert--error" role="alert"><?= View::escape($error) ?></div><?php endforeach; ?>

<?php if (!$agencies): ?>
<div class="notice" role="status">Your account has no active government-agency assignment. Contact an administrator to configure your agency affiliation.</div>
<?php else: ?>

<!-- Workflow Navigation Tabs -->
<div class="card mb-6" style="padding: 0.75rem 1rem;">
  <div style="display: flex; gap: 0.75rem; flex-wrap: wrap; align-items: center;">
    <span style="font-weight: 600; font-size: 0.875rem; color: #4b5563; margin-right: 0.5rem;">Select Verification Desk:</span>
    <button type="button" class="button button--secondary tab-btn <?= $activeTab === 'certificate' ? 'button--primary' : '' ?>" onclick="switchDesk('certificate', this)" id="tab-btn-certificate">
      General Certificate Desk
    </button>
    <?php if ($can_immigration): ?>
    <button type="button" class="button button--secondary tab-btn <?= $activeTab === 'immigration' ? 'button--primary' : '' ?>" onclick="switchDesk('immigration', this)" id="tab-btn-immigration">
      Immigration Department Desk
    </button>
    <?php endif; ?>
    <?php if ($can_police): ?>
    <button type="button" class="button button--secondary tab-btn <?= $activeTab === 'police' ? 'button--primary' : '' ?>" onclick="switchDesk('police', this)" id="tab-btn-police">
      Sierra Leone Police Desk
    </button>
    <?php endif; ?>
  </div>
</div>

<div class="grid">
  <!-- Verification Form Column -->
  <section class="card">
    <!-- Tab 1: General Certificate Verification -->
    <div id="desk-certificate" class="desk-pane <?= $activeTab === 'certificate' ? '' : 'hidden' ?>" style="<?= $activeTab === 'certificate' ? '' : 'display: none;' ?>">
      <h2>Certificate verification</h2>
      <p style="font-size: 0.875rem; color: #6b7280; margin-bottom: 1rem;">Verify the authenticity and current legal status of an EasyHelp birth or death certificate.</p>
      <form class="form-stack" method="post" action="<?= View::escape(Url::to('/agency/verify')) ?>">
        <input type="hidden" name="_token" value="<?= View::escape($csrf) ?>">
        <input type="hidden" name="verification_type" value="CERTIFICATE">
        <label class="field">Assigned agency
          <select name="government_agency_id" required>
            <?php foreach ($agencies as $agency): ?>
            <option value="<?= (int)$agency['id'] ?>"><?= View::escape($agency['name'].' ('.$agency['code'].')') ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <label class="field">Certificate number
          <input name="certificate_number" required maxlength="32" placeholder="BCERT-2026-ABC1234567">
        </label>
        <label class="field">Agency request reference (optional)
          <input name="request_reference" maxlength="100" placeholder="e.g. REF-2026-001">
        </label>
        <label class="field">Verification purpose
          <textarea name="purpose" required minlength="10" maxlength="255" rows="3" placeholder="State authorized reason (e.g. Passport applicant document verification)."></textarea>
        </label>
        <button class="button button--primary" type="submit">Verify certificate</button>
      </form>
    </div>

    <?php if ($can_immigration): ?>
    <!-- Tab 2: Immigration Department Desk -->
    <div id="desk-immigration" class="desk-pane <?= $activeTab === 'immigration' ? '' : 'hidden' ?>" style="<?= $activeTab === 'immigration' ? '' : 'display: none;' ?>">
      <h2>Immigration Department desk</h2>
      <p style="font-size: 0.875rem; color: #6b7280; margin-bottom: 1rem;">Verify Sierra Leone citizenship by descent, parent-child lineage, and birth data for passport issuance.</p>
      
      <!-- Sub-workflow selector -->
      <div style="display: flex; gap: 0.5rem; margin-bottom: 1rem;">
        <button type="button" class="button button--secondary button--sm" id="imm-sub-lineage-btn" onclick="toggleImmWorkflow('lineage')">Parent-Child Lineage</button>
        <button type="button" class="button button--secondary button--sm" id="imm-sub-age-btn" onclick="toggleImmWorkflow('age')">Birth &amp; Age Check</button>
      </div>

      <!-- Lineage Form -->
      <div id="imm-form-lineage">
        <form class="form-stack" method="post" action="<?= View::escape(Url::to('/agency/verify')) ?>">
          <input type="hidden" name="_token" value="<?= View::escape($csrf) ?>">
          <input type="hidden" name="verification_type" value="IMMIGRATION_LINEAGE">
          <label class="field">Assigned agency
            <select name="government_agency_id" required>
              <?php foreach ($agencies as $agency): ?>
              <option value="<?= (int)$agency['id'] ?>"><?= View::escape($agency['name'].' ('.$agency['code'].')') ?></option>
              <?php endforeach; ?>
            </select>
          </label>
          <label class="field">Applicant (Child) National ID or Birth Reg Number
            <input name="child_identifier" required maxlength="80" placeholder="e.g. SL-CIT-2026-ABC12345 or BREG-2026-0001">
          </label>
          <label class="field">Parent National ID or Full Name
            <input name="parent_identifier" required maxlength="80" placeholder="e.g. SL-CIT-2026-XYZ98765 or Fatmata Kamara">
          </label>
          <label class="field">Passport file / application reference
            <input name="request_reference" maxlength="100" placeholder="e.g. PPT-APP-2026-8891">
          </label>
          <label class="field">Verification purpose
            <textarea name="purpose" required minlength="10" maxlength="255" rows="3" placeholder="Authorized purpose (e.g. Passport application citizenship by descent verification)."></textarea>
          </label>
          <button class="button button--primary" type="submit">Verify citizenship lineage</button>
        </form>
      </div>

      <!-- Age Form -->
      <div id="imm-form-age" style="display: none;">
        <form class="form-stack" method="post" action="<?= View::escape(Url::to('/agency/verify')) ?>">
          <input type="hidden" name="_token" value="<?= View::escape($csrf) ?>">
          <input type="hidden" name="verification_type" value="IMMIGRATION_AGE">
          <label class="field">Assigned agency
            <select name="government_agency_id" required>
              <?php foreach ($agencies as $agency): ?>
              <option value="<?= (int)$agency['id'] ?>"><?= View::escape($agency['name'].' ('.$agency['code'].')') ?></option>
              <?php endforeach; ?>
            </select>
          </label>
          <label class="field">Birth registration reference number
            <input name="registration_number" required maxlength="80" placeholder="e.g. BREG-2026-0001">
          </label>
          <label class="field">Claimed date of birth
            <input type="date" name="claimed_date_of_birth" required>
          </label>
          <label class="field">Travel document application reference
            <input name="request_reference" maxlength="100" placeholder="e.g. VISA-APP-2026-4412">
          </label>
          <label class="field">Verification purpose
            <textarea name="purpose" required minlength="10" maxlength="255" rows="3" placeholder="Authorized purpose (e.g. Travel document applicant age consistency verification)."></textarea>
          </label>
          <button class="button button--primary" type="submit">Verify birth record &amp; age</button>
        </form>
      </div>
    </div>
    <?php endif; ?>

    <?php if ($can_police): ?>
    <!-- Tab 3: Sierra Leone Police Desk -->
    <div id="desk-police" class="desk-pane <?= $activeTab === 'police' ? '' : 'hidden' ?>" style="<?= $activeTab === 'police' ? '' : 'display: none;' ?>">
      <h2>Sierra Leone Police desk</h2>
      <p style="font-size: 0.875rem; color: #6b7280; margin-bottom: 1rem;">Perform criminal investigation inquiries, deceased status confirmation, and age bracket classification.</p>
      
      <!-- Sub-workflow selector -->
      <div style="display: flex; gap: 0.5rem; margin-bottom: 1rem;">
        <button type="button" class="button button--secondary button--sm" id="slp-sub-deceased-btn" onclick="toggleSlpWorkflow('deceased')">Deceased Status Check</button>
        <button type="button" class="button button--secondary button--sm" id="slp-sub-age-btn" onclick="toggleSlpWorkflow('age')">Age &amp; Juvenile Classification</button>
      </div>

      <!-- Deceased Form -->
      <div id="slp-form-deceased">
        <form class="form-stack" method="post" action="<?= View::escape(Url::to('/agency/verify')) ?>">
          <input type="hidden" name="_token" value="<?= View::escape($csrf) ?>">
          <input type="hidden" name="verification_type" value="POLICE_DECEASED">
          <label class="field">Assigned agency
            <select name="government_agency_id" required>
              <?php foreach ($agencies as $agency): ?>
              <option value="<?= (int)$agency['id'] ?>"><?= View::escape($agency['name'].' ('.$agency['code'].')') ?></option>
              <?php endforeach; ?>
            </select>
          </label>
          <label class="field">Citizen National ID or Death Reg Number
            <input name="identifier" required maxlength="80" placeholder="e.g. SL-CIT-2026-ABC12345 or DREG-2026-0001">
          </label>
          <label class="field">Police incident / case file reference
            <input name="request_reference" maxlength="100" placeholder="e.g. SLP-CID-2026-9921">
          </label>
          <label class="field">Verification purpose
            <textarea name="purpose" required minlength="10" maxlength="255" rows="3" placeholder="Authorized purpose (e.g. Criminal investigation into reported deceased identity)."></textarea>
          </label>
          <button class="button button--primary" type="submit">Verify deceased status</button>
        </form>
      </div>

      <!-- Age Confirmation Form -->
      <div id="slp-form-age" style="display: none;">
        <form class="form-stack" method="post" action="<?= View::escape(Url::to('/agency/verify')) ?>">
          <input type="hidden" name="_token" value="<?= View::escape($csrf) ?>">
          <input type="hidden" name="verification_type" value="POLICE_AGE">
          <label class="field">Assigned agency
            <select name="government_agency_id" required>
              <?php foreach ($agencies as $agency): ?>
              <option value="<?= (int)$agency['id'] ?>"><?= View::escape($agency['name'].' ('.$agency['code'].')') ?></option>
              <?php endforeach; ?>
            </select>
          </label>
          <label class="field">Citizen National ID or Birth Reg Number
            <input name="identifier" required maxlength="80" placeholder="e.g. SL-CIT-2026-XYZ12345 or BREG-2026-0001">
          </label>
          <label class="field">Claimed date of birth
            <input type="date" name="claimed_date_of_birth" required>
          </label>
          <label class="field">Court docket / investigation reference
            <input name="request_reference" maxlength="100" placeholder="e.g. SLP-CRIM-2026-1044">
          </label>
          <label class="field">Verification purpose
            <textarea name="purpose" required minlength="10" maxlength="255" rows="3" placeholder="Authorized purpose (e.g. Suspect juvenile vs adult status determination for court filing)."></textarea>
          </label>
          <button class="button button--primary" type="submit">Verify age &amp; jurisdiction</button>
        </form>
      </div>
    </div>
    <?php endif; ?>
  </section>

  <!-- Result Display Column -->
  <section class="card">
    <h2>Restricted result</h2>
    <?php if (!$result): ?>
      <p style="color: #6b7280;">No verification has been submitted in this session.</p>
    <?php elseif ($result['outcome'] === 'NOT_FOUND'): ?>
      <div class="notice" role="status">No matching civil registration record or citizen was found.</div>
    <?php else: ?>
      <?php $vtype = $result['verification_type'] ?? 'CERTIFICATE'; ?>
      <dl class="status-list">
        <div class="status-row">
          <dt>Outcome</dt>
          <dd>
            <span class="badge <?= $result['outcome'] === 'VALID' ? 'badge--ok' : 'badge--warn' ?>">
              <?= View::escape($result['outcome']) ?>
            </span>
          </dd>
        </div>

        <?php if ($vtype === 'CERTIFICATE'): ?>
          <div class="status-row"><dt>Certificate</dt><dd><?= View::escape($result['certificate_number']) ?></dd></div>
          <div class="status-row"><dt>Type</dt><dd><?= View::escape($result['certificate_type']) ?></dd></div>
          <div class="status-row"><dt>Status</dt><dd><?= View::escape($result['certificate_status']) ?></dd></div>
          <div class="status-row"><dt>Limited holder</dt><dd><?= View::escape($result['limited_name']) ?></dd></div>
          <div class="status-row"><dt>Registration date</dt><dd><?= View::escape($result['registration_date']) ?></dd></div>
          <div class="status-row"><dt>Issue date</dt><dd><?= View::escape($result['issue_date']) ?></dd></div>

        <?php elseif ($vtype === 'IMMIGRATION_LINEAGE'): ?>
          <div class="status-row">
            <dt>Lineage confirmation</dt>
            <dd>
              <span class="badge <?= !empty($result['relationship_confirmed']) ? 'badge--ok' : 'badge--error' ?>">
                <?= !empty($result['relationship_confirmed']) ? 'CONFIRMED' : 'UNCONFIRMED' ?>
              </span>
            </dd>
          </div>
          <div class="status-row"><dt>Applicant</dt><dd><?= View::escape($result['child_limited_name']) ?></dd></div>
          <div class="status-row"><dt>Relationship type</dt><dd><?= View::escape($result['relationship_type'] ?: 'None established') ?></dd></div>
          <div class="status-row"><dt>Parent</dt><dd><?= View::escape($result['parent_limited_name']) ?></dd></div>
          <div class="status-row"><dt>Citizenship basis</dt><dd><?= View::escape($result['citizenship_basis']) ?></dd></div>
          <div class="status-row"><dt>Civil record ref</dt><dd><?= View::escape($result['registration_number']) ?></dd></div>

        <?php elseif ($vtype === 'IMMIGRATION_AGE'): ?>
          <div class="status-row">
            <dt>Date of birth match</dt>
            <dd>
              <span class="badge <?= !empty($result['date_of_birth_matches']) ? 'badge--ok' : 'badge--error' ?>">
                <?= !empty($result['date_of_birth_matches']) ? 'MATCHES' : 'DOES NOT MATCH' ?>
              </span>
            </dd>
          </div>
          <div class="status-row"><dt>Subject</dt><dd><?= View::escape($result['limited_name']) ?></dd></div>
          <div class="status-row"><dt>Registration ref</dt><dd><?= View::escape($result['registration_number']) ?></dd></div>
          <div class="status-row"><dt>Record status</dt><dd><?= View::escape($result['record_status']) ?></dd></div>
          <div class="status-row"><dt>District</dt><dd><?= View::escape($result['district']) ?></dd></div>

        <?php elseif ($vtype === 'POLICE_DECEASED'): ?>
          <div class="status-row">
            <dt>Civil death record</dt>
            <dd>
              <span class="badge <?= !empty($result['is_recorded_deceased']) ? 'badge--warn' : 'badge--ok' ?>">
                <?= !empty($result['is_recorded_deceased']) ? 'DECEASED' : 'ALIVE / NOT RECORDED DECEASED' ?>
              </span>
            </dd>
          </div>
          <div class="status-row"><dt>Subject</dt><dd><?= View::escape($result['limited_name']) ?></dd></div>
          <?php if (!empty($result['is_recorded_deceased'])): ?>
          <div class="status-row"><dt>Date of death</dt><dd><?= View::escape($result['death_date']) ?></dd></div>
          <div class="status-row"><dt>Cause category</dt><dd><?= View::escape($result['cause_category']) ?></dd></div>
          <div class="status-row"><dt>Death reg number</dt><dd><?= View::escape($result['registration_number']) ?></dd></div>
          <?php endif; ?>

        <?php elseif ($vtype === 'POLICE_AGE'): ?>
          <div class="status-row">
            <dt>Date of birth match</dt>
            <dd>
              <span class="badge <?= !empty($result['date_of_birth_matches']) ? 'badge--ok' : 'badge--error' ?>">
                <?= !empty($result['date_of_birth_matches']) ? 'MATCHES' : 'DOES NOT MATCH' ?>
              </span>
            </dd>
          </div>
          <div class="status-row"><dt>Subject</dt><dd><?= View::escape($result['limited_name']) ?></dd></div>
          <div class="status-row"><dt>Age classification</dt><dd><strong><?= View::escape($result['age_classification']) ?></strong></dd></div>
          <?php if ($result['approximate_age_years'] !== null): ?>
          <div class="status-row"><dt>Approximate age</dt><dd><?= (int)$result['approximate_age_years'] ?> years</dd></div>
          <?php endif; ?>

        <?php endif; ?>
      </dl>
    <?php endif; ?>
  </section>
</div>
<?php endif; ?>

<!-- Scoped Verification History -->
<section class="card table-card mt-8">
  <h2>Verification history</h2>
  <div class="table-scroll">
    <table>
      <thead>
        <tr>
          <th>Date</th>
          <th>Agency</th>
          <th>Desk / Type</th>
          <th>Officer</th>
          <th>Reference</th>
          <th>Certificate / Target</th>
          <th>Purpose</th>
          <th>Outcome</th>
        </tr>
      </thead>
      <tbody>
        <?php if (!$history): ?>
        <tr><td colspan="8">No agency verification history recorded.</td></tr>
        <?php endif; ?>
        <?php foreach ($history as $row): ?>
        <tr>
          <td><?= View::escape($row['verified_at']) ?></td>
          <td><?= View::escape($row['agency_name']) ?></td>
          <td>
            <span class="badge badge--muted">
              <?= View::escape(str_replace('_', ' ', (string)($row['verification_type'] ?? 'CERTIFICATE'))) ?>
            </span>
          </td>
          <td><?= View::escape($row['username']) ?></td>
          <td><?= View::escape($row['request_reference'] ?: '—') ?></td>
          <td><?= View::escape($row['certificate_number'] ?: 'Direct query') ?></td>
          <td><?= View::escape($row['purpose']) ?></td>
          <td>
            <span class="badge <?= $row['outcome'] === 'VALID' ? 'badge--ok' : 'badge--warn' ?>">
              <?= View::escape($row['outcome']) ?>
            </span>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>

<script>
function switchDesk(deskId, btn) {
  document.querySelectorAll('.desk-pane').forEach(function(el) {
    el.style.display = 'none';
  });
  document.querySelectorAll('.tab-btn').forEach(function(el) {
    el.classList.remove('button--primary');
    el.classList.add('button--secondary');
  });
  var target = document.getElementById('desk-' + deskId);
  if (target) {
    target.style.display = 'block';
  }
  if (btn) {
    btn.classList.remove('button--secondary');
    btn.classList.add('button--primary');
  }
}

function toggleImmWorkflow(type) {
  var lForm = document.getElementById('imm-form-lineage');
  var aForm = document.getElementById('imm-form-age');
  var lBtn = document.getElementById('imm-sub-lineage-btn');
  var aBtn = document.getElementById('imm-sub-age-btn');
  if (type === 'lineage') {
    if (lForm) lForm.style.display = 'block';
    if (aForm) aForm.style.display = 'none';
    if (lBtn) { lBtn.classList.add('button--primary'); lBtn.classList.remove('button--secondary'); }
    if (aBtn) { aBtn.classList.add('button--secondary'); aBtn.classList.remove('button--primary'); }
  } else {
    if (lForm) lForm.style.display = 'none';
    if (aForm) aForm.style.display = 'block';
    if (lBtn) { lBtn.classList.add('button--secondary'); lBtn.classList.remove('button--primary'); }
    if (aBtn) { aBtn.classList.add('button--primary'); aBtn.classList.remove('button--secondary'); }
  }
}

function toggleSlpWorkflow(type) {
  var dForm = document.getElementById('slp-form-deceased');
  var aForm = document.getElementById('slp-form-age');
  var dBtn = document.getElementById('slp-sub-deceased-btn');
  var aBtn = document.getElementById('slp-sub-age-btn');
  if (type === 'deceased') {
    if (dForm) dForm.style.display = 'block';
    if (aForm) aForm.style.display = 'none';
    if (dBtn) { dBtn.classList.add('button--primary'); dBtn.classList.remove('button--secondary'); }
    if (aBtn) { aBtn.classList.add('button--secondary'); aBtn.classList.remove('button--primary'); }
  } else {
    if (dForm) dForm.style.display = 'none';
    if (aForm) aForm.style.display = 'block';
    if (dBtn) { dBtn.classList.add('button--secondary'); dBtn.classList.remove('button--primary'); }
    if (aBtn) { aBtn.classList.add('button--primary'); aBtn.classList.remove('button--secondary'); }
  }
}
</script>
