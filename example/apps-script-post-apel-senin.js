// --- KODE UNTUK SPREADSHEET (SELALU TAMBAH BARIS BARU DI BAWAH - TIDAK MENIMPA DATA LAMA) --- //
function parseWibDate(rawTimestamp) {
    if (!rawTimestamp) {
        return new Date();
    }

    var str = String(rawTimestamp).trim();
    var match = str.match(/^(\d{4}-\d{2}-\d{2})[ T](\d{2}:\d{2}(?::\d{2})?)$/);
    if (match) {
        var timePart = match[2].length === 5 ? match[2] + ":00" : match[2];
        var wibDate = new Date(match[1] + "T" + timePart + "+07:00");
        if (!isNaN(wibDate.getTime())) {
            return wibDate;
        }
    }

    var parsed = new Date(str);
    return isNaN(parsed.getTime()) ? new Date() : parsed;
}

function doPost(e) {
    var lock = LockService.getScriptLock();
    var hasLock = false;

    try {
        lock.waitLock(30000);
        hasLock = true;

        var sheet = SpreadsheetApp.getActiveSpreadsheet().getActiveSheet();
        var data = JSON.parse(e.postData.contents);

        if (data.action === 'add_attendance') {
            // Ambil baris pertama (Header) untuk mengetahui posisi kolom
            var lastCol = Math.max(sheet.getLastColumn(), 1);
            var headers = sheet.getRange(1, 1, 1, lastCol).getValues()[0];

            var targetColName = (data.employee_unsur || "").toString().trim().toUpperCase();

            // Handle header mismatch between form options and actual spreadsheet columns
            if (targetColName === "PENGELOLAAN SDM, ORGANISASI, DAN HUKUM") {
                targetColName = "PENGELOLAAN SUMBER DAYA MANUSIA, ORGANISASI, DAN HUKUM";
            } else if (targetColName === "ATASAN PERWAKILAN KEMENDUKBANGGA / BKKBN PROVINSI ACEH") {
                targetColName = "PERWAKILAN BKKBN PROVINSI ACEH";
            }

            var targetColumnIndex = headers.findIndex(h => h.toString().trim().toUpperCase() === targetColName);
            if (targetColumnIndex === -1 && data.employee_unsur) {
                var rawTargetName = data.employee_unsur.toString().trim().toUpperCase();
                targetColumnIndex = headers.findIndex(h => h.toString().trim().toUpperCase() === rawTargetName);
            }

            var dateObj = parseWibDate(data.timestamp);
            var formattedDate = Utilities.formatDate(dateObj, "Asia/Jakarta", "M/d/yyyy H:mm:ss");

            // Temukan kolom Timestamp (1-based index)
            var timestampIndex = headers.findIndex(h => h.toString().trim().toLowerCase() === "timestamp");
            var timeCol = timestampIndex !== -1 ? (timestampIndex + 1) : 1;

            var timKerjaIndex = headers.findIndex(h => h.toString().trim().toUpperCase() === "SILAHKAN PILIH TIM KERJA");
            var sesiIndex = headers.findIndex(h => {
                var txt = h.toString().trim().toUpperCase();
                return txt.includes("NAMA SESI") || txt.includes("PASSWORD") || txt.includes("KETERANGAN");
            });

            // Selalu tambah baris baru di paling bawah tanpa menimpa data lama
            var rowLength = Math.max(
                headers.length,
                timeCol,
                timKerjaIndex !== -1 ? timKerjaIndex + 1 : 0,
                targetColumnIndex !== -1 ? targetColumnIndex + 1 : 0,
                sesiIndex !== -1 ? sesiIndex + 1 : 0
            );
            var rowData = new Array(rowLength);
            for (var j = 0; j < rowData.length; j++) { rowData[j] = ""; }

            rowData[timeCol - 1] = formattedDate;
            if (timKerjaIndex !== -1) rowData[timKerjaIndex] = data.employee_unsur || "";
            if (targetColumnIndex !== -1) rowData[targetColumnIndex] = data.employee_name || "";
            if (sesiIndex !== -1) rowData[sesiIndex] = data.event_name || "";

            sheet.appendRow(rowData);
            SpreadsheetApp.flush();

            return ContentService.createTextOutput(JSON.stringify({
                "status": "success",
                "message": "Added new row",
                "row": sheet.getLastRow()
            })).setMimeType(ContentService.MimeType.JSON);
        }

        return ContentService.createTextOutput(JSON.stringify({
            "status": "error",
            "message": "Unknown action: " + data.action
        })).setMimeType(ContentService.MimeType.JSON);
    } catch (err) {
        return ContentService.createTextOutput(JSON.stringify({ "status": "error", "message": err.message }))
            .setMimeType(ContentService.MimeType.JSON);
    } finally {
        if (hasLock) {
            lock.releaseLock();
        }
    }
}
