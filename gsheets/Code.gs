/**
 * OMKOI xAIoT 2027 — Google Sheets + Google Drive JSON Cloud Backend
 * Deploy with personal @gmail.com account:
 *   Extensions > Apps Script > Paste > Save > Deploy > New deployment > Web app
 *   Execute as: Me | Who has access: Anyone
 */

const SPREADSHEET_ID = ''; // Leave blank to bind automatically to active Spreadsheet
const ADMIN_KEY = 'admin2027'; // Change before production if needed
const BACKUP_JSON_FILENAME = 'omkoi_xaiot2027_db_backup.json';

const TABLES_SCHEMA = {
  Participants: ['student_code', 'pin_code', 'prefix', 'full_name', 'class_level', 'group_no', 'source', 'status', 'created_at'],
  QuizAttempts: ['student_code', 'full_name', 'group_no', 'quiz_type', 'score', 'total_questions', 'submitted_at'],
  Evaluations: ['anonymous_token', 'group_no', 'organization', 'learning', 'hands_on', 'overall', 'feedback', 'created_at'],
  Certificates: ['student_code', 'full_name', 'cert_no', 'verify_token', 'status', 'issued_at'],
  Diagnostics: ['inspector_name', 'subsystem', 'test_status', 'symptoms', 'action_notes', 'created_at'],
};

function getSpreadsheet_() {
  return SPREADSHEET_ID ? SpreadsheetApp.openById(SPREADSHEET_ID) : SpreadsheetApp.getActiveSpreadsheet();
}

function ensureSheet_(ss, tableName) {
  const headers = TABLES_SCHEMA[tableName];
  if (!headers) throw new Error('Unknown table: ' + tableName);
  let sheet = ss.getSheetByName(tableName);
  if (!sheet) {
    sheet = ss.insertSheet(tableName);
    sheet.appendRow(headers);
    sheet.getRange(1, 1, 1, headers.length).setFontWeight('bold');
    sheet.setFrozenRows(1);
  } else if (sheet.getLastRow() === 0) {
    sheet.appendRow(headers);
  }
  return sheet;
}

function readTable_(ss, tableName) {
  const sheet = ensureSheet_(ss, tableName);
  const values = sheet.getDataRange().getValues();
  if (values.length <= 1) return [];
  const headers = values[0].map(String);
  return values.slice(1).map((row) => {
    const obj = {};
    headers.forEach((h, i) => { obj[h] = row[i]; });
    return obj;
  });
}

function jsonOut_(obj) {
  return ContentService.createTextOutput(JSON.stringify(obj)).setMimeType(ContentService.MimeType.JSON);
}

function backupSnapshotToDrive_(ss) {
  try {
    const snapshot = { exported_at: new Date().toISOString(), tables: {} };
    Object.keys(TABLES_SCHEMA).forEach((t) => {
      snapshot.tables[t] = readTable_(ss, t);
    });
    const content = JSON.stringify(snapshot, null, 2);
    const files = DriveApp.getFilesByName(BACKUP_JSON_FILENAME);
    if (files.hasNext()) {
      files.next().setContent(content);
    } else {
      DriveApp.createFile(BACKUP_JSON_FILENAME, content, MimeType.PLAIN_TEXT);
    }
    return true;
  } catch (err) {
    return false;
  }
}

function doGet(e) {
  try {
    const params = (e && e.parameter) ? e.parameter : {};
    const action = String(params.action || 'ping');
    const ss = getSpreadsheet_();

    if (action === 'ping') {
      return jsonOut_({ ok: true, project: 'omkoi-xaiot2027', time: new Date().toISOString() });
    }

    if (action === 'public_summary') {
      const participants = readTable_(ss, 'Participants').map((p) => ({
        student_code: p.student_code,
        prefix: p.prefix,
        full_name: p.full_name,
        class_level: p.class_level,
        group_no: Number(p.group_no) || 1,
        source: p.source || 'onsite',
        status: p.status || 'checked_in',
      }));
      const quizzes = readTable_(ss, 'QuizAttempts');
      const evaluations = readTable_(ss, 'Evaluations');
      const certificates = readTable_(ss, 'Certificates');
      return jsonOut_({
        ok: true,
        participants,
        quizzes,
        evaluations,
        certificates,
      });
    }

    if (action === 'verify_cert') {
      const code = String(params.code || '').trim().toUpperCase();
      const certs = readTable_(ss, 'Certificates');
      const found = certs.find((c) =>
        String(c.verify_token || '').toUpperCase() === code ||
        String(c.cert_no || '').toUpperCase() === code
      );
      return jsonOut_({ ok: true, found: !!found, certificate: found || null });
    }

    if (action === 'export_json') {
      if (String(params.admin_key || '') !== ADMIN_KEY) {
        return jsonOut_({ ok: false, error: 'Unauthorized admin_key' });
      }
      const backedUp = backupSnapshotToDrive_(ss);
      const data = {};
      Object.keys(TABLES_SCHEMA).forEach((t) => { data[t] = readTable_(ss, t); });
      return jsonOut_({ ok: true, drive_backup: backedUp, tables: data });
    }

    return jsonOut_({ ok: false, error: 'Unknown action: ' + action });
  } catch (err) {
    return jsonOut_({ ok: false, error: String(err) });
  }
}

function doPost(e) {
  const lock = LockService.getScriptLock();
  try {
    lock.waitLock(15000);
    const raw = (e && e.postData && e.postData.contents) ? e.postData.contents : '{}';
    const payload = JSON.parse(raw);
    const action = String(payload.action || 'insert');
    const table = String(payload.table || '');
    const record = payload.record || {};
    const ss = getSpreadsheet_();

    if (action === 'login_student') {
      const code = String(payload.student_code || '').trim().toUpperCase();
      const pin = String(payload.pin_code || '').trim();
      const rows = readTable_(ss, 'Participants');
      const match = rows.find((r) => String(r.student_code).toUpperCase() === code && String(r.pin_code) === pin);
      if (!match) return jsonOut_({ ok: false, error: 'รหัสผู้เข้าอบรมหรือ PIN 4 หลักไม่ถูกต้อง' });
      return jsonOut_({
        ok: true,
        student: {
          student_code: match.student_code,
          prefix: match.prefix,
          full_name: match.full_name,
          class_level: match.class_level,
          group_no: Number(match.group_no) || 1,
          source: match.source,
          status: match.status,
        },
      });
    }

    if (action === 'insert' || action === 'upsert') {
      const sheet = ensureSheet_(ss, table);
      const headers = TABLES_SCHEMA[table];
      const nowIso = new Date().toISOString();
      if (!record.created_at && headers.indexOf('created_at') !== -1) record.created_at = nowIso;
      if (!record.submitted_at && headers.indexOf('submitted_at') !== -1) record.submitted_at = nowIso;
      if (!record.issued_at && headers.indexOf('issued_at') !== -1) record.issued_at = nowIso;

      // Prevent duplicate anonymous evaluation or certificate
      if (action === 'upsert' && payload.unique_key) {
        const keyCol = headers.indexOf(payload.unique_key);
        const keyVal = String(record[payload.unique_key] || '');
        if (keyCol !== -1 && keyVal !== '') {
          const allVals = sheet.getDataRange().getValues();
          for (let r = 1; r < allVals.length; r++) {
            if (String(allVals[r][keyCol]) === keyVal) {
              const updatedRow = headers.map((h) => (record[h] !== undefined ? record[h] : allVals[r][headers.indexOf(h)]));
              sheet.getRange(r + 1, 1, 1, headers.length).setValues([updatedRow]);
              backupSnapshotToDrive_(ss);
              return jsonOut_({ ok: true, mode: 'updated', table, record });
            }
          }
        }
      }

      const row = headers.map((h) => (record[h] !== undefined && record[h] !== null ? record[h] : ''));
      sheet.appendRow(row);
      backupSnapshotToDrive_(ss);
      return jsonOut_({ ok: true, mode: 'inserted', table, record });
    }

    return jsonOut_({ ok: false, error: 'Unsupported action: ' + action });
  } catch (err) {
    return jsonOut_({ ok: false, error: String(err) });
  } finally {
    lock.releaseLock();
  }
}
