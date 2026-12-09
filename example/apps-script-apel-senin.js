/**
 * Google Apps Script - Presensi Apel Senin (COMBINED)
 * =====================================================
 * Menggabungkan fungsi GET (baca data untuk dashboard) dan
 * POST (tulis data dari fitur presensi pegawai).
 *
 * Deploy sebagai Web App:
 *   - Execute as: "Me"
 *   - Who has access: "Anyone"
 * Lalu copy URL-nya ke .env sebagai APEL_SENIN_SCRIPT_URL
 *
 * Struktur Spreadsheet:
 *   Kolom 0 : Timestamp
 *   Kolom 1 : Email Address
 *   Kolom 2 : SILAHKAN PILIH TIM KERJA
 *   Kolom 3-14 : Nama peserta per tim (sesuai mapping di bawah)
 *   Kolom 15: APAKAH IKUT APEL SENIN (opsional)
 *   Kolom 16: KETERANGAN (opsional)
 */

// =========================================================
// KONFIGURASI — sesuaikan jika nama sheet / kolom berubah
// =========================================================
const CONFIG = {
  // Sheet yang dibaca untuk GET (dashboard)
  SHEET_NAMES: ['Form Responses 1', 'Form Responses 2'],

  // Sheet aktif yang dituju saat POST (tulis presensi baru)
  ACTIVE_SHEET_NAME: 'Form Responses 2',

  COL_TIMESTAMP: 0,
  COL_EMAIL: 1,
  COL_TIM_KERJA: 2,

  // Map: Nama Tim Kerja (uppercase) → index kolom nama peserta (0-indexed)
  TIM_KOLOM_MAP: {
    'PENGELOLAAN KEPENDUDUKAN': 6,
    'KELUARGA BERENCANA DAN KESEHATAN REPRODUKSI': 12,
    'PEMBANGUNAN KELUARGA': 4,
    'PENGGERAKKAN MASYARAKAT DAN PENGELOLAAN LINI LAPANGAN': 8,
    'PERENCANAAN DAN KEUANGAN': 3,
    'PENGELOLAAN SDM, ORGANISASI, DAN HUKUM': 10,
    'PENGELOLAAN MANAJEMEN KINERJA': 9,
    'UMUM, HUMAS, DAN PROTOKOL': 5,
    'DATA DAN INFORMASI': 13,
    'ATASAN PERWAKILAN KEMENDUKBANGGA / BKKBN PROVINSI ACEH': 14,
  },

  COL_IKUT_APEL: -1,
  COL_KETERANGAN: 15,
};

// =========================================================
// ROUTER UTAMA
// =========================================================

/**
 * GET → Kembalikan semua data presensi sebagai JSON array.
 * Dipakai oleh dashboard Laravel untuk menampilkan statistik.
 */
function doGet(e) {
  try {
    const data = getAllAttendanceData();
    return ContentService
      .createTextOutput(JSON.stringify(data))
      .setMimeType(ContentService.MimeType.JSON);
  } catch (error) {
    return ContentService
      .createTextOutput(JSON.stringify({ error: error.message, stack: error.stack }))
      .setMimeType(ContentService.MimeType.JSON);
  }
}

/**
 * POST → Tambahkan satu baris presensi pegawai di paling bawah spreadsheet.
 * Dipakai oleh fitur lain (misal: QR presensi, form web, dsb).
 *
 * Body JSON yang diharapkan:
 * {
 *   "action":        "add_attendance",
 *   "event_name":    "APEL SENIN ...",
 *   "employee_name": "NAMA PEGAWAI",
 *   "employee_unsur":"NAMA TIM KERJA",   ← dipakai sebagai kolom target
 *   "timestamp":     "2026-01-26 07:30:00" (WIB / ISO string)
 * }
 *
 * Perilaku:
 *  Selalu menambahkan baris baru di baris paling bawah sheet aktif
 *  tanpa mencari atau menimpa data presensi lama.
 */
function doPost(e) {
  const lock = LockService.getScriptLock();
  let hasLock = false;

  try {
    lock.waitLock(30000);
    hasLock = true;

    const ss = SpreadsheetApp.getActiveSpreadsheet();
    const sheet = ss.getSheetByName(CONFIG.ACTIVE_SHEET_NAME) || ss.getActiveSheet();

    const data = JSON.parse(e.postData.contents);

    if (data.action !== 'add_attendance') {
      return jsonResponse({ status: 'error', message: 'Unknown action: ' + data.action });
    }

    // ── Header ──────────────────────────────────────────────
    const lastCol = Math.max(sheet.getLastColumn(), 1);
    const headers = sheet.getRange(1, 1, 1, lastCol).getValues()[0];

    // Kolom Timestamp (1-based)
    const timestampIdx = headers.findIndex(h => h.toString().trim().toLowerCase() === 'timestamp');
    const timeCol = timestampIdx !== -1 ? (timestampIdx + 1) : (CONFIG.COL_TIMESTAMP + 1);

    // Kolom Tim Kerja (0-based)
    let timKerjaIdx = headers.findIndex(
      h => h.toString().trim().toUpperCase() === 'SILAHKAN PILIH TIM KERJA'
    );
    if (timKerjaIdx === -1) {
      timKerjaIdx = CONFIG.COL_TIM_KERJA;
    }

    // Kolom nama peserta berdasarkan Tim Kerja
    const targetColIdx = resolveTargetColumnIndex(data.employee_unsur, headers);

    // Kolom Nama Sesi / Password / Keterangan (0-based)
    let sesiIdx = headers.findIndex(h => {
      const txt = h.toString().trim().toUpperCase();
      return txt.includes('NAMA SESI') || txt.includes('PASSWORD') || txt.includes('KETERANGAN');
    });
    if (sesiIdx === -1 && CONFIG.COL_KETERANGAN >= 0) {
      sesiIdx = CONFIG.COL_KETERANGAN;
    }

    // Format timestamp ke WIB
    const dateObj = parseWibDate(data.timestamp);
    const formattedDate = Utilities.formatDate(dateObj, 'Asia/Jakarta', 'M/d/yyyy H:mm:ss');

    // ── Selalu tambah baris baru di paling bawah ────────────
    const rowLength = Math.max(
      headers.length,
      timeCol,
      timKerjaIdx >= 0 ? timKerjaIdx + 1 : 0,
      targetColIdx >= 0 ? targetColIdx + 1 : 0,
      sesiIdx >= 0 ? sesiIdx + 1 : 0
    );
    const rowData = new Array(rowLength).fill('');

    rowData[timeCol - 1] = formattedDate;
    if (timKerjaIdx >= 0) rowData[timKerjaIdx] = data.employee_unsur || '';
    if (targetColIdx !== -1) rowData[targetColIdx] = data.employee_name || '';
    if (sesiIdx >= 0) rowData[sesiIdx] = data.event_name || '';

    sheet.appendRow(rowData);
    SpreadsheetApp.flush();

    return jsonResponse({
      status: 'success',
      message: 'Added new row',
      row: sheet.getLastRow(),
    });

  } catch (err) {
    return jsonResponse({ status: 'error', message: err.message });
  } finally {
    if (hasLock) {
      lock.releaseLock();
    }
  }
}

// =========================================================
// BACA SEMUA DATA PRESENSI (untuk doGet / dashboard)
// =========================================================
function getAllAttendanceData() {
  const ss = SpreadsheetApp.getActiveSpreadsheet();
  const allRows = [];

  CONFIG.SHEET_NAMES.forEach(sheetName => {
    const sheet = ss.getSheetByName(sheetName);
    if (!sheet) return;

    const lastRow = sheet.getLastRow();
    if (lastRow < 2) return;

    const data = sheet.getRange(1, 1, lastRow, sheet.getLastColumn()).getValues();
    const headers = data[0];

    for (let i = 1; i < data.length; i++) {
      const row = data[i];
      const rawTimestamp = row[CONFIG.COL_TIMESTAMP];
      if (!rawTimestamp) continue;

      const tim = String(row[CONFIG.COL_TIM_KERJA] || '').trim().toUpperCase();
      if (!tim) continue;

      // Cari nama dari kolom tim yang sesuai
      let nama = '';
      const timNorm = normalizeTeamName(tim);

      for (const [timKey, colIdx] of Object.entries(CONFIG.TIM_KOLOM_MAP)) {
        if (normalizeTeamName(timKey) === timNorm) {
          const val = String(row[colIdx] || '').trim();
          if (val) { nama = val; }
          break;
        }
      }

      // Fallback: cek semua kolom tim
      if (!nama) {
        for (const colIdx of Object.values(CONFIG.TIM_KOLOM_MAP)) {
          if (colIdx < row.length) {
            const val = String(row[colIdx] || '').trim();
            if (val) { nama = val; break; }
          }
        }
      }

      if (!nama) continue;

      // Format timestamp → string
      let timestampStr = '';
      try {
        timestampStr = rawTimestamp instanceof Date
          ? Utilities.formatDate(rawTimestamp, Session.getScriptTimeZone(), 'yyyy-MM-dd HH:mm:ss')
          : String(rawTimestamp);
      } catch (_) {
        timestampStr = String(rawTimestamp);
      }

      const ikutApel = (CONFIG.COL_IKUT_APEL >= 0 && CONFIG.COL_IKUT_APEL < row.length)
        ? String(row[CONFIG.COL_IKUT_APEL] || 'Ya').trim() || 'Ya'
        : 'Ya';
      const keterangan = (CONFIG.COL_KETERANGAN >= 0 && CONFIG.COL_KETERANGAN < row.length)
        ? String(row[CONFIG.COL_KETERANGAN] || '').trim()
        : '';
      const email = String(row[CONFIG.COL_EMAIL] || '').trim();

      allRows.push({
        timestamp: timestampStr,
        email: email,
        tim_kerja: tim,
        nama: nama,
        ikut_apel: ikutApel,
        keterangan: keterangan,
        source_sheet: sheetName,
      });
    }
  });

  return allRows;
}

// =========================================================
// HELPERS
// =========================================================
function normalizeTeamName(name) {
  return String(name || '').trim().toUpperCase().replace(/\s+/g, ' ').replace(/[,.]+$/, '').trim();
}

function resolveTargetColumnIndex(employeeUnsur, headers) {
  const aliases = {
    'PENGELOLAAN SUMBER DAYA MANUSIA, ORGANISASI, DAN HUKUM': 'PENGELOLAAN SDM, ORGANISASI, DAN HUKUM',
    'HUKUM DAN KEPEGAWAIAN': 'PENGELOLAAN SDM, ORGANISASI, DAN HUKUM',
    'PELATIHAN DAN PENGEMBANGAN KOMPETENSI': 'PENGELOLAAN SDM, ORGANISASI, DAN HUKUM',
    'PERWAKILAN BKKBN PROVINSI ACEH': 'ATASAN PERWAKILAN KEMENDUKBANGGA / BKKBN PROVINSI ACEH',
    'KELUARGA SEJAHTERA DAN PEMBANGUNAN KELUARGA': 'PEMBANGUNAN KELUARGA',
    'UMUM, PELAYANAN PUBLIK DAN PENGELOLAAN BMN': 'UMUM, HUMAS, DAN PROTOKOL',
    'HUBUNGAN MASYARAKAT DAN INFORMASI PUBLIK': 'UMUM, HUMAS, DAN PROTOKOL',
    'PENGENDALIAN PENDUDUK DAN JAKSTRA': 'PENGELOLAAN KEPENDUDUKAN',
    'PENGGERAKKAN DAN PERAN SERTA MASYARAKAT': 'PENGGERAKKAN MASYARAKAT DAN PENGELOLAAN LINI LAPANGAN',
    'ZI WBK/WBBM DAN SPIP': 'PENGELOLAAN MANAJEMEN KINERJA',
    'BINA KELUARGA BERENCANA DAN KESEHATAN REPRODUKSI': 'KELUARGA BERENCANA DAN KESEHATAN REPRODUKSI',
    'PELAPORAN STATISTIK DAN PENGELOLAAN TIK': 'DATA DAN INFORMASI',
  };

  let normUnsur = normalizeTeamName(employeeUnsur);
  if (aliases[normUnsur]) {
    normUnsur = normalizeTeamName(aliases[normUnsur]);
  }

  for (const [timKey, colIdx] of Object.entries(CONFIG.TIM_KOLOM_MAP)) {
    if (normalizeTeamName(timKey) === normUnsur) {
      return colIdx;
    }
  }

  // Fallback: cari di header
  const rawNorm = normalizeTeamName(employeeUnsur);
  return headers.findIndex(h => {
    const hNorm = normalizeTeamName(h.toString());
    return hNorm === normUnsur || hNorm === rawNorm;
  });
}

function parseWibDate(rawTimestamp) {
  if (!rawTimestamp) {
    return new Date();
  }

  const str = String(rawTimestamp).trim();
  // Format dari Laravel toDateTimeString(): "YYYY-MM-DD HH:mm:ss" atau "YYYY-MM-DD HH:mm"
  const match = str.match(/^(\d{4}-\d{2}-\d{2})[ T](\d{2}:\d{2}(?::\d{2})?)$/);
  if (match) {
    const timePart = match[2].length === 5 ? match[2] + ':00' : match[2];
    const wibDate = new Date(match[1] + 'T' + timePart + '+07:00');
    if (!isNaN(wibDate.getTime())) {
      return wibDate;
    }
  }

  const parsed = new Date(str);
  return isNaN(parsed.getTime()) ? new Date() : parsed;
}

function jsonResponse(obj) {
  return ContentService
    .createTextOutput(JSON.stringify(obj))
    .setMimeType(ContentService.MimeType.JSON);
}

// =========================================================
// TEST FUNCTIONS (jalankan manual dari editor Apps Script)
// =========================================================
function testGetData() {
  const data = getAllAttendanceData();
  Logger.log('Total rows: ' + data.length);
  data.slice(0, 5).forEach(r => Logger.log(JSON.stringify(r)));

  const teams = {};
  data.forEach(r => { teams[r.tim_kerja] = (teams[r.tim_kerja] || 0) + 1; });
  Logger.log('By team:');
  Object.entries(teams).forEach(([t, c]) => Logger.log(t + ': ' + c));
}

function testPostData() {
  const mockEvent = {
    postData: {
      contents: JSON.stringify({
        action: 'add_attendance',
        event_name: 'TEST APEL SENIN',
        employee_name: 'WAHYU RIZKY, ST',
        employee_unsur: 'DATA DAN INFORMASI',
        timestamp: '2026-12-09 07:30:00',
      })
    }
  };
  const result = doPost(mockEvent);
  Logger.log(result.getContent());
}
