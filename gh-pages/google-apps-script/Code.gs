/**
 * Omkoi GLOBE xAIoT 2027 — Google Apps Script Web App Backend
 * สำหรับเชื่อมต่อกับเว็บอบรมแบบ Static (GitHub Pages) + Backup Webhook จาก smartfarm/
 *
 * วิธีตั้งค่า:
 * 1. สร้าง Google Sheet ใหม่ -> Extensions -> Apps Script -> วางโค้ดนี้ลงใน Code.gs
 * 2. (แนะนำ) ไปที่ Project Settings -> Script Properties -> เพิ่มคีย์ ADMIN_PIN (ค่าเริ่มต้น: Omkoi2027!)
 * 3. กด Deploy -> New deployment -> Web app
 *    - Execute as: Me
 *    - Who has access: Anyone
 * 4. นำ Web App URL ไปใส่ใน gh-pages/assets/js/config.js (APPS_SCRIPT_URL)
 */

var DEFAULT_EVAL_QUESTIONS = [
  { id: 1, question_text: 'ความพึงพอใจโดยรวมต่อโครงการอบรมเชิงปฏิบัติการ', category: 'ความพึงพอใจโดยรวม', sort_order: 1, is_active: 1 },
  { id: 2, question_text: 'ความชัดเจนและความน่าสนใจของเนื้อหาและสื่อการสอนทั้ง 4 ฐาน', category: 'เนื้อหาและสื่อการสอน', sort_order: 2, is_active: 1 },
  { id: 3, question_text: 'ความเหมาะสมของอุปกรณ์และกิจกรรมฝึกปฏิบัติจริง', category: 'อุปกรณ์และภาคปฏิบัติ', sort_order: 3, is_active: 1 },
  { id: 4, question_text: 'การถ่ายทอดความรู้และการดูแลของทีมวิทยากร LEQS', category: 'ทีมวิทยากร', sort_order: 4, is_active: 1 },
  { id: 5, question_text: 'ความมั่นใจในการนำความรู้ GLOBE xAIoT ไปประยุกต์ใช้จริง', category: 'การนำไปประยุกต์ใช้', sort_order: 5, is_active: 1 }
];

function getAdminPin_() {
  var pin = PropertiesService.getScriptProperties().getProperty('ADMIN_PIN');
  return pin && String(pin).trim() !== '' ? String(pin).trim() : 'Omkoi2027!';
}

function isValidAdminPin_(providedPin) {
  if (providedPin === null || providedPin === undefined) return false;
  return String(providedPin).trim() === getAdminPin_();
}

function jsonOut_(obj) {
  return ContentService
    .createTextOutput(JSON.stringify(obj))
    .setMimeType(ContentService.MimeType.JSON);
}

function nowIso_() {
  return Utilities.formatDate(new Date(), 'Asia/Bangkok', 'yyyy-MM-dd HH:mm:ss');
}

function ensureSheet_(ss, name, headers) {
  var sheet = ss.getSheetByName(name);
  if (!sheet) {
    sheet = ss.insertSheet(name);
    sheet.appendRow(headers);
    sheet.setFrozenRows(1);
  } else if (sheet.getLastRow() === 0) {
    sheet.appendRow(headers);
    sheet.setFrozenRows(1);
  }
  return sheet;
}

function initSheets_() {
  var ss = SpreadsheetApp.getActiveSpreadsheet();
  var qSheet = ensureSheet_(ss, 'eval_questions', [
    'id', 'question_text', 'category', 'sort_order', 'is_active', 'created_at', 'updated_at'
  ]);
  ensureSheet_(ss, 'evaluations', [
    'id', 'created_at', 'participant_name', 'participant_role', 'overall_avg', 'comment'
  ]);
  ensureSheet_(ss, 'eval_answers', [
    'id', 'evaluation_id', 'question_id', 'rating', 'created_at'
  ]);
  ensureSheet_(ss, 'quiz_results', [
    'id', 'created_at', 'quiz_type', 'participant_name', 'student_group', 'score', 'total_questions'
  ]);
  ensureSheet_(ss, 'diagnostics', [
    'id', 'created_at', 'inspector_name', 'subsystem', 'test_status', 'symptoms', 'action_notes', 'safety_verified'
  ]);
  ensureSheet_(ss, 'smartfarm_backup', [
    'id', 'received_at', 'device_id', 'severity', 'alert_type', 'message', 'raw_json'
  ]);

  if (qSheet.getLastRow() <= 1) {
    var ts = nowIso_();
    for (var i = 0; i < DEFAULT_EVAL_QUESTIONS.length; i++) {
      var q = DEFAULT_EVAL_QUESTIONS[i];
      qSheet.appendRow([q.id, q.question_text, q.category, q.sort_order, q.is_active, ts, ts]);
    }
  }

  return ss;
}

function getNextId_(sheet) {
  var lastRow = sheet.getLastRow();
  if (lastRow <= 1) return 1;
  var ids = sheet.getRange(2, 1, lastRow - 1, 1).getValues();
  var maxId = 0;
  for (var i = 0; i < ids.length; i++) {
    var v = Number(ids[i][0]) || 0;
    if (v > maxId) maxId = v;
  }
  return maxId + 1;
}

function readQuestions_(ss, includeAll) {
  var sheet = ss.getSheetByName('eval_questions');
  var lastRow = sheet.getLastRow();
  if (lastRow <= 1) return [];
  var rows = sheet.getRange(2, 1, lastRow - 1, 7).getValues();
  var list = [];
  for (var i = 0; i < rows.length; i++) {
    var r = rows[i];
    var active = Number(r[4]) === 1 ? 1 : 0;
    if (!includeAll && active !== 1) continue;
    list.push({
      id: Number(r[0]),
      question_text: String(r[1] || ''),
      category: String(r[2] || 'ความพึงพอใจโดยรวม'),
      sort_order: Number(r[3]) || 1,
      is_active: active,
      created_at: String(r[5] || ''),
      updated_at: String(r[6] || '')
    });
  }
  list.sort(function (a, b) {
    return (a.sort_order - b.sort_order) || (a.id - b.id);
  });
  return list;
}

function readDiagnostics_(ss) {
  var sheet = ss.getSheetByName('diagnostics');
  var lastRow = sheet.getLastRow();
  var counts = { ok: 0, warning: 0, fault: 0, untested: 0 };
  if (lastRow <= 1) {
    return { logs: [], counts: counts };
  }
  var rows = sheet.getRange(2, 1, lastRow - 1, 8).getValues();
  var all = [];
  for (var i = 0; i < rows.length; i++) {
    var r = rows[i];
    var st = String(r[4] || 'untested');
    if (counts.hasOwnProperty(st)) counts[st]++;
    all.push({
      id: Number(r[0]),
      created_at: String(r[1] || ''),
      inspector_name: String(r[2] || ''),
      subsystem: String(r[3] || ''),
      test_status: st,
      symptoms: String(r[5] || ''),
      action_notes: String(r[6] || ''),
      safety_verified: Number(r[7]) === 1 ? 1 : 0
    });
  }
  all.reverse();
  return { logs: all.slice(0, 20), counts: counts };
}

function buildEvalSummary_(ss) {
  var questions = readQuestions_(ss, true);
  var evalSheet = ss.getSheetByName('evaluations');
  var ansSheet = ss.getSheetByName('eval_answers');

  var evalLast = evalSheet.getLastRow();
  var totalResponses = evalLast > 1 ? (evalLast - 1) : 0;
  var recentComments = [];

  if (evalLast > 1) {
    var evalRows = evalSheet.getRange(2, 1, evalLast - 1, 6).getValues();
    for (var i = evalRows.length - 1; i >= 0 && recentComments.length < 25; i--) {
      var comment = String(evalRows[i][5] || '').trim();
      if (comment !== '') {
        recentComments.push({
          participant_name: String(evalRows[i][2] || 'ผู้เข้าร่วมอบรม (ไม่ระบุชื่อ)'),
          participant_role: String(evalRows[i][3] || 'นักเรียน'),
          comment: comment,
          created_at: String(evalRows[i][1] || '')
        });
      }
    }
  }

  var ratingsByQ = {};
  var allRatings = [];
  var ansLast = ansSheet.getLastRow();
  if (ansLast > 1) {
    var ansRows = ansSheet.getRange(2, 1, ansLast - 1, 5).getValues();
    for (var j = 0; j < ansRows.length; j++) {
      var qId = Number(ansRows[j][2]);
      var val = Number(ansRows[j][3]);
      if (val >= 1 && val <= 5) {
        if (!ratingsByQ[qId]) ratingsByQ[qId] = [];
        ratingsByQ[qId].push(val);
        allRatings.push(val);
      }
    }
  }

  var overallAvg = 0;
  if (allRatings.length > 0) {
    var sumAll = 0;
    for (var k = 0; k < allRatings.length; k++) sumAll += allRatings[k];
    overallAvg = Math.round((sumAll / allRatings.length) * 100) / 100;
  }

  var questionsStats = [];
  for (var m = 0; m < questions.length; m++) {
    var q = questions[m];
    var arr = ratingsByQ[q.id] || [];
    var n = arr.length;
    var mean = 0;
    var sd = 0;
    if (n > 0) {
      var s = 0;
      for (var p = 0; p < n; p++) s += arr[p];
      mean = s / n;
      if (n > 1) {
        var sq = 0;
        for (var r = 0; r < n; r++) sq += Math.pow(arr[r] - mean, 2);
        sd = Math.sqrt(sq / (n - 1));
      }
    }
    questionsStats.push({
      id: q.id,
      question_text: q.question_text,
      category: q.category,
      response_count: n,
      avg_rating: Math.round(mean * 100) / 100,
      sd_rating: Math.round(sd * 100) / 100
    });
  }

  return {
    ok: true,
    total_responses: totalResponses,
    overall_avg: overallAvg,
    questions_stats: questionsStats,
    recent_comments: recentComments
  };
}

function doGet(e) {
  try {
    var params = (e && e.parameter) ? e.parameter : {};
    var action = String(params.action || 'ping').trim();

    if (action === 'ping') {
      return jsonOut_({
        ok: true,
        service: 'omkoi-xaiot2027-gas',
        timestamp: nowIso_()
      });
    }

    var ss = initSheets_();

    if (action === 'eval_questions') {
      var includeAll = String(params.include_all || '') === '1' && isValidAdminPin_(params.pin);
      return jsonOut_({
        ok: true,
        questions: readQuestions_(ss, includeAll)
      });
    }

    if (action === 'eval_summary') {
      if (!isValidAdminPin_(params.pin)) {
        return jsonOut_({ ok: false, error: 'รหัส PIN ผู้ดูแลไม่ถูกต้อง' });
      }
      return jsonOut_(buildEvalSummary_(ss));
    }

    if (action === 'diagnostics_list') {
      var diag = readDiagnostics_(ss);
      return jsonOut_({
        ok: true,
        logs: diag.logs,
        counts: diag.counts
      });
    }

    return jsonOut_({ ok: false, error: 'Unknown action: ' + action });
  } catch (err) {
    return jsonOut_({ ok: false, error: String(err && err.message ? err.message : err) });
  }
}

function doPost(e) {
  var lock = LockService.getScriptLock();
  lock.waitLock(10000);
  try {
    var raw = (e && e.postData && e.postData.contents) ? e.postData.contents : '{}';
    var body = JSON.parse(raw);
    var action = String(body.action || '').trim();
    var ss = initSheets_();
    var ts = nowIso_();

    if (action === 'submit_evaluation') {
      var ratings = body.ratings || {};
      var keys = Object.keys(ratings);
      if (keys.length === 0) {
        return jsonOut_({ ok: false, error: 'กรุณาให้คะแนนอย่างน้อย 1 ข้อ' });
      }

      var sum = 0;
      var count = 0;
      var validPairs = [];
      for (var i = 0; i < keys.length; i++) {
        var qId = Number(keys[i]);
        var score = Number(ratings[keys[i]]);
        if (qId > 0 && score >= 1 && score <= 5) {
          validPairs.push([qId, score]);
          sum += score;
          count++;
        }
      }
      if (count === 0) {
        return jsonOut_({ ok: false, error: 'คะแนนต้องอยู่ระหว่าง 1–5 หัวใจ' });
      }

      var evalSheet = ss.getSheetByName('evaluations');
      var ansSheet = ss.getSheetByName('eval_answers');
      var evalId = getNextId_(evalSheet);
      var avg = Math.round((sum / count) * 100) / 100;

      evalSheet.appendRow([
        evalId,
        ts,
        String(body.participant_name || '').trim().slice(0, 150),
        String(body.participant_role || 'นักเรียน').trim().slice(0, 80),
        avg,
        String(body.comment || '').trim().slice(0, 1000)
      ]);

      var nextAnsId = getNextId_(ansSheet);
      for (var j = 0; j < validPairs.length; j++) {
        ansSheet.appendRow([nextAnsId + j, evalId, validPairs[j][0], validPairs[j][1], ts]);
      }

      return jsonOut_({ ok: true, evaluation_id: evalId, saved_answers: validPairs.length });
    }

    if (action === 'submit_quiz') {
      var quizSheet = ss.getSheetByName('quiz_results');
      var quizId = getNextId_(quizSheet);
      var qType = String(body.quiz_type || 'pretest') === 'posttest' ? 'posttest' : 'pretest';
      var name = String(body.participant_name || '').trim().slice(0, 150);
      if (name === '') {
        return jsonOut_({ ok: false, error: 'กรุณาระบุชื่อผู้เข้าอบรม' });
      }
      var groupNo = Number(body.student_group) === 2 ? 2 : 1;
      var scoreVal = Number(body.score) || 0;
      var totalQ = Number(body.total_questions) || 10;

      quizSheet.appendRow([quizId, ts, qType, name, groupNo, scoreVal, totalQ]);
      return jsonOut_({ ok: true, id: quizId });
    }

    if (action === 'submit_diagnostic') {
      var diagSheet = ss.getSheetByName('diagnostics');
      var inspector = String(body.inspector_name || '').trim().slice(0, 120);
      var symptoms = String(body.symptoms || '').trim().slice(0, 1000);
      if (inspector === '' || symptoms === '') {
        return jsonOut_({ ok: false, error: 'กรุณากรอกชื่อผู้ตรวจและอาการ/ผลการทดสอบ' });
      }
      var diagId = getNextId_(diagSheet);
      diagSheet.appendRow([
        diagId,
        ts,
        inspector,
        String(body.subsystem || 'esp32_board').trim(),
        String(body.test_status || 'untested').trim(),
        symptoms,
        String(body.action_notes || '').trim().slice(0, 1000),
        body.safety_verified ? 1 : 0
      ]);

      var updatedDiag = readDiagnostics_(ss);
      return jsonOut_({
        ok: true,
        id: diagId,
        logs: updatedDiag.logs,
        counts: updatedDiag.counts
      });
    }

    if (action === 'eval_question_save') {
      if (!isValidAdminPin_(body.pin)) {
        return jsonOut_({ ok: false, error: 'รหัส PIN ผู้ดูแลไม่ถูกต้อง' });
      }
      var qText = String(body.question_text || '').trim().slice(0, 255);
      if (qText === '') {
        return jsonOut_({ ok: false, error: 'กรุณาระบุข้อความคำถาม' });
      }
      var cat = String(body.category || 'ความพึงพอใจโดยรวม').trim().slice(0, 80) || 'ความพึงพอใจโดยรวม';
      var sortOrder = Math.max(1, Number(body.sort_order) || 1);
      var isActive = (body.is_active === false || Number(body.is_active) === 0) ? 0 : 1;
      var targetId = Number(body.id) || 0;

      var qSheet = ss.getSheetByName('eval_questions');
      var lastRow = qSheet.getLastRow();
      var updated = false;

      if (targetId > 0 && lastRow > 1) {
        var rows = qSheet.getRange(2, 1, lastRow - 1, 7).getValues();
        for (var r = 0; r < rows.length; r++) {
          if (Number(rows[r][0]) === targetId) {
            qSheet.getRange(r + 2, 2, 1, 6).setValues([[qText, cat, sortOrder, isActive, rows[r][5], ts]]);
            updated = true;
            break;
          }
        }
      }

      if (!updated) {
        targetId = getNextId_(qSheet);
        qSheet.appendRow([targetId, qText, cat, sortOrder, isActive, ts, ts]);
      }

      var allQs = readQuestions_(ss, true);
      var savedQ = null;
      for (var s = 0; s < allQs.length; s++) {
        if (allQs[s].id === targetId) { savedQ = allQs[s]; break; }
      }
      return jsonOut_({ ok: true, question: savedQ, questions: allQs });
    }

    if (action === 'eval_question_delete') {
      if (!isValidAdminPin_(body.pin)) {
        return jsonOut_({ ok: false, error: 'รหัส PIN ผู้ดูแลไม่ถูกต้อง' });
      }
      var delId = Number(body.id) || 0;
      if (delId <= 0) {
        return jsonOut_({ ok: false, error: 'ระบุ ID คำถามไม่ถูกต้อง' });
      }
      var qSheetDel = ss.getSheetByName('eval_questions');
      var lastR = qSheetDel.getLastRow();
      if (lastR > 1) {
        var ids = qSheetDel.getRange(2, 1, lastR - 1, 1).getValues();
        for (var d = ids.length - 1; d >= 0; d--) {
          if (Number(ids[d][0]) === delId) {
            qSheetDel.deleteRow(d + 2);
            break;
          }
        }
      }
      return jsonOut_({ ok: true, questions: readQuestions_(ss, true) });
    }

    if (action === 'smartfarm_webhook') {
      var bkSheet = ss.getSheetByName('smartfarm_backup');
      var bkId = getNextId_(bkSheet);
      bkSheet.appendRow([
        bkId,
        ts,
        String(body.device_id || body.device_code || ''),
        String(body.severity || 'info'),
        String(body.alert_type || 'telemetry_backup'),
        String(body.message || ''),
        raw.slice(0, 4000)
      ]);
      return jsonOut_({ ok: true, id: bkId });
    }

    return jsonOut_({ ok: false, error: 'Unknown POST action: ' + action });
  } catch (err) {
    return jsonOut_({ ok: false, error: String(err && err.message ? err.message : err) });
  } finally {
    lock.releaseLock();
  }
}
