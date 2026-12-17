/**
 * ============================================================================
 * GOOGLE APPS SCRIPT — UPDATE INDIKATOR SKP PER DESA (ACEH - SKP PER DESA FINAL)
 * ============================================================================
 *
 * CARA DEPLOY:
 * 1. Upload file Excel "ACEH - SKP PER DESA FINAL.xlsx" ke Google Drive.
 * 2. Buka file tersebut di Google Drive -> klik "Buka dengan Google Spreadsheet"
 *    (lalu pilih File -> Simpan sebagai Google Spreadsheet agar murni format Sheets).
 * 3. Di Google Spreadsheet, klik menu: Ekstensi (Extensions) -> Apps Script.
 * 4. Hapus semua isi kode bawaan di Code.gs, lalu tempel seluruh isi file ini.
 * 5. Klik ikon Simpan (Ctrl+S / Cmd+S).
 * 6. Klik tombol "Terapkan" (Deploy) -> "Deployment baru" (New deployment):
 *    - Jenis (Select type): Aplikasi Web (Web app)
 *    - Jalankan sebagai (Execute as): Saya (Me)
 *    - Yang memiliki akses (Who has access): Siapa saja (Anyone)
 * 7. Klik Terapkan -> Izinkan akses (Authorize access).
 * 8. Salin URL Web App (.../exec) lalu masukkan ke file .env Laravel:
 *    SKP_DESA_SCRIPT_URL=https://script.google.com/macros/s/.../exec
 */

const SHEET_NAME = 'ACEH';
const VALIDATION_SHEET_NAME = 'VALIDASI TARGET KEC';
const COLOR_VALID_GREEN = '#92d050';
const COLOR_INVALID_RED = '#ff0000';
const SCRIPT_CACHE_TTL_SECONDS = 600;
const KIE_132_PER_PKB = 132;

function makeCacheHash_(text) {
  const raw = Utilities.computeDigest(Utilities.DigestAlgorithm.MD5, String(text || ''));
  return raw.map(function (b) {
    const hex = (b < 0 ? b + 256 : b).toString(16);
    return hex.length === 1 ? '0' + hex : hex;
  }).join('');
}

function getTargetSheet_() {
  const ss = SpreadsheetApp.getActiveSpreadsheet();
  return ss.getSheetByName(SHEET_NAME) || ss.getSheets()[0];
}

function jsonOutput_(payload) {
  return ContentService
    .createTextOutput(JSON.stringify(payload))
    .setMimeType(ContentService.MimeType.JSON);
}

function colIndexToLetter_(colIndex) {
  let num = colIndex;
  let letter = '';
  while (num > 0) {
    const rem = (num - 1) % 26;
    letter = String.fromCharCode(65 + rem) + letter;
    num = Math.floor((num - 1) / 26);
  }
  return letter;
}

function normalizeIdentity_(val) {
  return String(val || '').trim().toUpperCase().replace(/\s+/g, ' ');
}

function detectColumns_(headers) {
  let kabupatenCol = 0;
  let kodeKecamatanCol = 0;
  let kecamatanCol = 0;
  let kodeDesaCol = 0;
  let desaCol = 0;
  let pkbCol = 0;
  let nipCol = 0;
  let keteranganCol = 0;
  let kie132Col = 0;

  for (let i = 0; i < headers.length; i++) {
    const h = normalizeIdentity_(headers[i]);
    const col = i + 1;
    if ((h === 'KABUPATEN' || h === 'KABUPATEN/KOTA' || h === 'KABUPATEN / KOTA') && !kabupatenCol) {
      kabupatenCol = col;
    } else if (h === 'KODE KECAMATAN' && !kodeKecamatanCol) {
      kodeKecamatanCol = col;
    } else if (h === 'KECAMATAN' && !kecamatanCol) {
      kecamatanCol = col;
    } else if (h === 'KODE DESA' && !kodeDesaCol) {
      kodeDesaCol = col;
    } else if ((h === 'NAMA DESA' || h === 'DESA') && !desaCol) {
      desaCol = col;
    } else if ((h === 'NAMA PKB' || h === 'PKB') && !pkbCol) {
      pkbCol = col;
    } else if (h === 'NIP' && !nipCol) {
      nipCol = col;
    } else if (h === 'KETERANGAN' && !keteranganCol) {
      keteranganCol = col;
    }

    if (!kie132Col && h.indexOf('KOMUNIKASI, INFORMASI, DAN EDUKASI') !== -1 && h.indexOf('132') !== -1) {
      kie132Col = col;
    }
  }

  if (!kabupatenCol) kabupatenCol = 1;
  if (!kecamatanCol) kecamatanCol = kodeKecamatanCol ? 3 : 2;
  if (!desaCol) desaCol = kodeDesaCol ? 5 : 3;

  const identityCols = [];
  [kabupatenCol, kodeKecamatanCol, kecamatanCol, kodeDesaCol, desaCol].forEach(function (c) {
    if (c && identityCols.indexOf(c) === -1) {
      identityCols.push(c);
    }
  });

  const lockedCols = identityCols.slice();
  if (keteranganCol && lockedCols.indexOf(keteranganCol) === -1) {
    lockedCols.push(keteranganCol);
  }

  const maxMetaCol = Math.max(kabupatenCol, kodeKecamatanCol, kecamatanCol, kodeDesaCol, desaCol, pkbCol, nipCol, 1);

  return {
    kabupatenCol: kabupatenCol,
    kodeKecamatanCol: kodeKecamatanCol,
    kecamatanCol: kecamatanCol,
    kodeDesaCol: kodeDesaCol,
    desaCol: desaCol,
    pkbCol: pkbCol,
    nipCol: nipCol,
    keteranganCol: keteranganCol,
    kie132Col: kie132Col,
    identityCols: identityCols,
    lockedCols: lockedCols,
    maxMetaCol: maxMetaCol,
  };
}

function ensureKeteranganColumn_(sheet, headers, meta) {
  if (meta.keteranganCol && meta.keteranganCol > 0) {
    return meta.keteranganCol;
  }
  const newCol = sheet.getLastColumn() + 1;
  const headerCell = sheet.getRange(1, newCol);
  headerCell.setValue('KETERANGAN');
  headerCell.setFontWeight('bold');
  headers.push('KETERANGAN');
  meta.keteranganCol = newCol;
  if (meta.lockedCols.indexOf(newCol) === -1) {
    meta.lockedCols.push(newCol);
  }
  return newCol;
}

function classifyColorGroup_(hex) {
  const clean = String(hex || '').trim().toLowerCase();
  const m = clean.match(/^#([0-9a-f]{6})$/);
  if (!m) {
    return 'none';
  }
  const r = parseInt(m[1].slice(0, 2), 16);
  const g = parseInt(m[1].slice(2, 4), 16);
  const b = parseInt(m[1].slice(4, 6), 16);

  if (r > g + 25 && r > b + 25) {
    return 'red';
  }
  if (g > r + 20 && g > b + 20) {
    return 'green';
  }
  if (b > r + 20 && b > g + 20) {
    return 'blue';
  }
  return 'none';
}

function parseNumericValue_(val) {
  const raw = String(val === undefined || val === null ? '' : val).trim();
  if (!raw || raw === '-') {
    return 0;
  }
  const upper = raw.toUpperCase().replace(/\s+/g, ' ');
  if (upper === 'TIDAK ADA' || upper === 'TIDAK' || upper === 'ADA') {
    return 0;
  }
  const cleaned = raw.replace(/\s+/g, '').replace(/,/g, '.');
  if (!/^-?\d+(\.\d+)?$/.test(cleaned)) {
    return 0;
  }
  const num = Number(cleaned);
  return isFinite(num) ? num : 0;
}

function roundTwoDecimals_(num) {
  return Math.round((Number(num) + Number.EPSILON) * 100) / 100;
}

function getValidationTargetsForKecamatan_(acehHeaders, kabupaten, kecamatan) {
  const targetKab = normalizeIdentity_(kabupaten);
  const targetKec = normalizeIdentity_(kecamatan);
  const cacheKey = 'skp_vt_v1_' + makeCacheHash_(acehHeaders.length + '|' + targetKab + '||' + targetKec);

  try {
    const cache = CacheService.getScriptCache();
    const cachedRaw = cache.get(cacheKey);
    if (cachedRaw !== null) {
      return cachedRaw === 'NULL' ? null : JSON.parse(cachedRaw);
    }
  } catch (ignore) {}

  const ss = SpreadsheetApp.getActiveSpreadsheet();
  const valSheet = ss.getSheetByName(VALIDATION_SHEET_NAME);
  if (!valSheet || valSheet.getLastRow() < 2 || valSheet.getLastColumn() < 3) {
    return null;
  }

  const valRows = valSheet.getDataRange().getValues();
  const valHeaders = valRows[0] || [];

  let valKabCol = 0;
  let valKecCol = 0;
  const acehColByNorm = {};

  for (let a = 0; a < acehHeaders.length; a++) {
    const nh = normalizeIdentity_(acehHeaders[a]);
    if (nh && !acehColByNorm[nh]) {
      acehColByNorm[nh] = a + 1;
    }
  }

  const mappedCols = [];
  for (let v = 0; v < valHeaders.length; v++) {
    const vh = normalizeIdentity_(valHeaders[v]);
    if (!vh) continue;
    if ((vh === 'KABUPATEN' || vh === 'KABUPATEN/KOTA' || vh === 'KABUPATEN / KOTA') && !valKabCol) {
      valKabCol = v + 1;
    } else if (vh === 'KECAMATAN' && !valKecCol) {
      valKecCol = v + 1;
    } else if (acehColByNorm[vh]) {
      mappedCols.push({ valIdx: v, acehCol: acehColByNorm[vh] });
    }
  }

  if (!valKabCol) valKabCol = 1;
  if (!valKecCol) valKecCol = 2;

  let matchedTargets = null;
  const cacheBatch = {};

  for (let r = 1; r < valRows.length; r++) {
    const row = valRows[r];
    const rowKab = normalizeIdentity_(row[valKabCol - 1]);
    const rowKec = normalizeIdentity_(row[valKecCol - 1]);
    if (!rowKab && !rowKec) continue;

    const targets = {};
    mappedCols.forEach(function (m) {
      targets[m.acehCol] = parseNumericValue_(row[m.valIdx]);
    });

    const rowKey = 'skp_vt_v1_' + makeCacheHash_(acehHeaders.length + '|' + rowKab + '||' + rowKec);
    cacheBatch[rowKey] = JSON.stringify(targets);

    if (rowKab === targetKab && rowKec === targetKec) {
      matchedTargets = targets;
    }
  }

  if (!matchedTargets) {
    cacheBatch[cacheKey] = 'NULL';
  }

  try {
    CacheService.getScriptCache().putAll(cacheBatch, SCRIPT_CACHE_TTL_SECONDS);
  } catch (ignore) {}

  return matchedTargets;
}

function expandRowIndexRanges_(ranges) {
  const indices = [];
  if (!Array.isArray(ranges)) return indices;
  for (let i = 0; i < ranges.length; i++) {
    const start = parseInt(ranges[i][0], 10);
    const len = parseInt(ranges[i][1], 10);
    for (let j = 0; j < len; j++) {
      indices.push(start + j);
    }
  }
  return indices;
}

function getKecamatanRowIndices_(sheet, lastRow, meta, kabupaten, kecamatan, bypassCache) {
  if (lastRow < 2) {
    return [];
  }
  const targetKab = normalizeIdentity_(kabupaten);
  const targetKec = normalizeIdentity_(kecamatan);
  const cacheKey = 'skp_ki_v1_' + lastRow + '_' + makeCacheHash_(targetKab + '||' + targetKec);

  if (!bypassCache) {
    try {
      const cachedRaw = CacheService.getScriptCache().get(cacheKey);
      if (cachedRaw !== null) {
        return expandRowIndexRanges_(JSON.parse(cachedRaw));
      }
    } catch (ignore) {}
  }

  const idMaxCol = Math.max(meta.kabupatenCol, meta.kecamatanCol);
  const idValues = sheet.getRange(2, 1, lastRow - 1, idMaxCol).getValues();
  const groupedRangesByKec = {};
  const lastRowByKec = {};

  for (let i = 0; i < idValues.length; i++) {
    const rowKab = normalizeIdentity_(idValues[i][meta.kabupatenCol - 1]);
    const rowKec = normalizeIdentity_(idValues[i][meta.kecamatanCol - 1]);
    if (!rowKab && !rowKec) continue;

    const kecKey = rowKab + '||' + rowKec;
    const rowNum = i + 2;
    if (!groupedRangesByKec[kecKey]) {
      groupedRangesByKec[kecKey] = [[rowNum, 1]];
      lastRowByKec[kecKey] = rowNum;
    } else if (rowNum === lastRowByKec[kecKey] + 1) {
      const arr = groupedRangesByKec[kecKey];
      arr[arr.length - 1][1] += 1;
      lastRowByKec[kecKey] = rowNum;
    } else {
      groupedRangesByKec[kecKey].push([rowNum, 1]);
      lastRowByKec[kecKey] = rowNum;
    }
  }

  const targetKecKey = targetKab + '||' + targetKec;
  const targetRanges = groupedRangesByKec[targetKecKey] || [];
  const cacheBatch = {};
  Object.keys(groupedRangesByKec).forEach(function (k) {
    cacheBatch['skp_ki_v1_' + lastRow + '_' + makeCacheHash_(k)] = JSON.stringify(groupedRangesByKec[k]);
  });
  if (!groupedRangesByKec[targetKecKey]) {
    cacheBatch[cacheKey] = '[]';
  }

  try {
    CacheService.getScriptCache().putAll(cacheBatch, SCRIPT_CACHE_TTL_SECONDS);
  } catch (ignore) {}

  return expandRowIndexRanges_(targetRanges);
}

function groupContiguousRanges_(rowIndices) {
  if (!rowIndices || rowIndices.length === 0) {
    return [];
  }
  const sorted = rowIndices.slice().sort(function (a, b) { return a - b; });
  const groups = [];
  let start = sorted[0];
  let prev = sorted[0];

  for (let i = 1; i < sorted.length; i++) {
    if (sorted[i] === prev + 1) {
      prev = sorted[i];
    } else {
      groups.push({ startRow: start, numRows: prev - start + 1 });
      start = sorted[i];
      prev = sorted[i];
    }
  }
  groups.push({ startRow: start, numRows: prev - start + 1 });
  return groups;
}

function extractPkbIdentityKey_(pkbVal, nipVal) {
  const nipDigits = String(nipVal || '').replace(/[^0-9]/g, '');
  if (nipDigits !== '') {
    return 'NIP:' + nipDigits;
  }
  const nameNorm = normalizeIdentity_(pkbVal);
  if (nameNorm === '' || nameNorm === '-' || nameNorm === 'TIDAK ADA' || nameNorm === 'KOSONG') {
    return '';
  }
  return 'NAME:' + nameNorm;
}

function evaluateKecamatanValidation_(sheet, lastRow, lastCol, meta, currentRowIndex, kabupaten, kecamatan, targetsMap, onlyCols, precomputedRowIndices, overrideCurrentRowMap, villagesOut) {
  const targetColKeys = targetsMap
    ? Object.keys(targetsMap).filter(function (k) {
        const ci = parseInt(k, 10);
        return ci >= 1 && ci <= lastCol && (!onlyCols || onlyCols.indexOf(ci) !== -1);
      })
    : [];

  if (
    meta.kie132Col
    && meta.kie132Col >= 1
    && meta.kie132Col <= lastCol
    && (!onlyCols || onlyCols.indexOf(meta.kie132Col) !== -1)
    && targetColKeys.indexOf(String(meta.kie132Col)) === -1
  ) {
    targetColKeys.push(String(meta.kie132Col));
  }

  if (targetColKeys.length === 0) {
    return {};
  }

  const usedCachedRowIndices = !(Array.isArray(precomputedRowIndices) && precomputedRowIndices.length > 0);
  const rowIndices = usedCachedRowIndices
    ? getKecamatanRowIndices_(sheet, lastRow, meta, kabupaten, kecamatan, false)
    : precomputedRowIndices;
  if (rowIndices.length === 0) {
    return {};
  }

  const targetKabNorm = normalizeIdentity_(kabupaten);
  const targetKecNorm = normalizeIdentity_(kecamatan);
  const rowGroups = groupContiguousRanges_(rowIndices);
  const totals = {};
  const currentRowValues = {};
  const collectVillages = Array.isArray(villagesOut);
  const villageValuesByCol = {};
  const pkbGroups = {};
  const emptyPkbRowIndices = [];
  let currentRowPkbKey = '';
  let cacheMismatchDetected = false;

  targetColKeys.forEach(function (k) {
    totals[k] = 0;
    currentRowValues[k] = 0;
    if (collectVillages) {
      villageValuesByCol[k] = {};
    }
  });

  rowGroups.forEach(function (g) {
    if (cacheMismatchDetected) return;
    const vals = sheet.getRange(g.startRow, 1, g.numRows, lastCol).getDisplayValues();
    for (let r = 0; r < vals.length; r++) {
      const actualRow = g.startRow + r;
      const rowData = vals[r];
      const getRowCell = function (colIdx) {
        if (!colIdx || colIdx > rowData.length) return '';
        const v = rowData[colIdx - 1];
        return v !== undefined && v !== null ? String(v).trim() : '';
      };

      if (
        usedCachedRowIndices
        && (
          normalizeIdentity_(getRowCell(meta.kabupatenCol)) !== targetKabNorm
          || normalizeIdentity_(getRowCell(meta.kecamatanCol)) !== targetKecNorm
        )
      ) {
        cacheMismatchDetected = true;
        return;
      }

      const pkbOverride = meta.pkbCol && actualRow === currentRowIndex
        && overrideCurrentRowMap
        && Object.prototype.hasOwnProperty.call(overrideCurrentRowMap, String(meta.pkbCol));
      const nipOverride = meta.nipCol && actualRow === currentRowIndex
        && overrideCurrentRowMap
        && Object.prototype.hasOwnProperty.call(overrideCurrentRowMap, String(meta.nipCol));
      const rowPkbVal = String(pkbOverride ? (overrideCurrentRowMap[String(meta.pkbCol)] ?? '') : getRowCell(meta.pkbCol)).trim();
      const rowNipVal = String(nipOverride ? (overrideCurrentRowMap[String(meta.nipCol)] ?? '') : getRowCell(meta.nipCol)).trim();
      const pkbKey = extractPkbIdentityKey_(rowPkbVal, rowNipVal);

      if (actualRow === currentRowIndex) {
        currentRowPkbKey = pkbKey;
      }

      if (collectVillages) {
        villagesOut.push({
          rowIndex: actualRow,
          kodeDesa: getRowCell(meta.kodeDesaCol),
          desa: getRowCell(meta.desaCol),
          pkb: rowPkbVal,
          nip: rowNipVal,
          pkbKey: pkbKey,
          isCurrent: actualRow === currentRowIndex,
        });
      }

      targetColKeys.forEach(function (k) {
        const ci = parseInt(k, 10);
        const hasOverride = actualRow === currentRowIndex
          && overrideCurrentRowMap
          && Object.prototype.hasOwnProperty.call(overrideCurrentRowMap, k);
        const rawCellVal = hasOverride
          ? String(overrideCurrentRowMap[k] !== undefined && overrideCurrentRowMap[k] !== null ? overrideCurrentRowMap[k] : '').trim()
          : getRowCell(ci);
        const num = parseNumericValue_(rawCellVal);
        totals[k] += num;
        if (actualRow === currentRowIndex) {
          currentRowValues[k] = num;
        }
        if (collectVillages) {
          villageValuesByCol[k][String(actualRow)] = rawCellVal;
        }
      });

      if (meta.kie132Col && targetColKeys.indexOf(String(meta.kie132Col)) !== -1) {
        const kieKey = String(meta.kie132Col);
        const kieHasOverride = actualRow === currentRowIndex
          && overrideCurrentRowMap
          && Object.prototype.hasOwnProperty.call(overrideCurrentRowMap, kieKey);
        const kieRawVal = kieHasOverride
          ? String(overrideCurrentRowMap[kieKey] !== undefined && overrideCurrentRowMap[kieKey] !== null ? overrideCurrentRowMap[kieKey] : '').trim()
          : getRowCell(meta.kie132Col);
        const kieNum = parseNumericValue_(kieRawVal);

        if (pkbKey !== '') {
          if (!pkbGroups[pkbKey]) {
            pkbGroups[pkbKey] = {
              key: pkbKey,
              pkb: rowPkbVal,
              nip: rowNipVal,
              rowIndices: [],
              kieTotal: 0,
              villageCount: 0,
            };
          } else {
            if (!pkbGroups[pkbKey].pkb && rowPkbVal) pkbGroups[pkbKey].pkb = rowPkbVal;
            if (!pkbGroups[pkbKey].nip && rowNipVal) pkbGroups[pkbKey].nip = rowNipVal;
          }
          pkbGroups[pkbKey].rowIndices.push(actualRow);
          pkbGroups[pkbKey].villageCount++;
          pkbGroups[pkbKey].kieTotal += kieNum;
        } else {
          emptyPkbRowIndices.push(actualRow);
        }
      }
    }
  });

  if (cacheMismatchDetected) {
    const freshRowIndices = getKecamatanRowIndices_(sheet, lastRow, meta, kabupaten, kecamatan, true);
    if (Array.isArray(villagesOut)) {
      villagesOut.length = 0;
    }
    return evaluateKecamatanValidation_(
      sheet,
      lastRow,
      lastCol,
      meta,
      currentRowIndex,
      kabupaten,
      kecamatan,
      targetsMap,
      onlyCols,
      freshRowIndices,
      overrideCurrentRowMap,
      villagesOut
    );
  }

  const pkbGroupKeys = Object.keys(pkbGroups);
  const result = {};
  targetColKeys.forEach(function (k) {
    const isKie132Col = Boolean(meta.kie132Col && Number(k) === meta.kie132Col);

    if (isKie132Col) {
      const pkbBreakdown = pkbGroupKeys.map(function (pk) {
        const g = pkbGroups[pk];
        const gTotal = roundTwoDecimals_(g.kieTotal);
        const gDiff = roundTwoDecimals_(gTotal - KIE_132_PER_PKB);
        return {
          key: g.key,
          pkb: g.pkb || (g.nip ? ('NIP ' + g.nip) : 'Tanpa Nama'),
          nip: g.nip,
          villageCount: g.villageCount,
          target: KIE_132_PER_PKB,
          total: gTotal,
          diff: gDiff,
          matched: Math.abs(gDiff) < 1e-6,
          isCurrentPkb: g.key === currentRowPkbKey,
        };
      });

      const activePkbGroup = (currentRowPkbKey !== '' && pkbGroups[currentRowPkbKey])
        ? pkbGroups[currentRowPkbKey]
        : null;
      const target = KIE_132_PER_PKB;
      const pkbTotal = activePkbGroup
        ? roundTwoDecimals_(activePkbGroup.kieTotal)
        : roundTwoDecimals_(currentRowValues[k]);
      const otherDesaTotal = activePkbGroup
        ? roundTwoDecimals_(pkbTotal - currentRowValues[k])
        : 0;
      const diff = roundTwoDecimals_(pkbTotal - target);
      const hasEmptyPkb = !activePkbGroup;

      const entry = {
        target: target,
        kecamatanTotal: pkbTotal,
        otherDesaTotal: otherDesaTotal,
        diff: diff,
        matched: !hasEmptyPkb && Math.abs(diff) < 1e-6,
        ruleType: 'per_pkb',
        perPkbTarget: KIE_132_PER_PKB,
        pkbCount: pkbGroupKeys.length,
        currentPkbKey: currentRowPkbKey,
        currentPkbName: activePkbGroup ? (activePkbGroup.pkb || activePkbGroup.nip) : '',
        currentPkbVillageCount: activePkbGroup ? activePkbGroup.villageCount : 1,
        hasEmptyPkb: hasEmptyPkb,
        pkbBreakdown: pkbBreakdown,
      };

      if (!collectVillages) {
        const colorGroups = pkbGroupKeys.map(function (pk) {
          const g = pkbGroups[pk];
          const gDiff = roundTwoDecimals_(g.kieTotal - KIE_132_PER_PKB);
          return {
            rowIndices: g.rowIndices,
            color: Math.abs(gDiff) < 1e-6 ? COLOR_VALID_GREEN : COLOR_INVALID_RED,
          };
        });
        if (emptyPkbRowIndices.length > 0) {
          colorGroups.push({
            rowIndices: emptyPkbRowIndices,
            color: COLOR_INVALID_RED,
          });
        }
        entry._colorGroups = colorGroups;
      }

      if (collectVillages) {
        entry.villageValues = villageValuesByCol[k];
      }
      result[k] = entry;
      return;
    }

    const target = roundTwoDecimals_(targetsMap[k]);
    const kecamatanTotal = roundTwoDecimals_(totals[k]);
    const otherDesaTotal = roundTwoDecimals_(kecamatanTotal - currentRowValues[k]);
    const diff = roundTwoDecimals_(kecamatanTotal - target);
    const entry = {
      target: target,
      kecamatanTotal: kecamatanTotal,
      otherDesaTotal: otherDesaTotal,
      diff: diff,
      matched: Math.abs(diff) < 1e-6,
    };
    if (collectVillages) {
      entry.villageValues = villageValuesByCol[k];
    }
    result[k] = entry;
  });

  return result;
}

function doGet(e) {
  try {
    const params = (e && e.parameter) || {};
    const action = String(params.action || 'getRegions').trim();
    const sheet = getTargetSheet_();
    const lastRow = sheet.getLastRow();
    const lastCol = sheet.getLastColumn();

    if (action === 'ping') {
      return jsonOutput_({
        success: true,
        sheetName: sheet.getName(),
        totalRows: Math.max(0, lastRow - 1),
        totalCols: lastCol,
      });
    }

    if (action === 'getRegions') {
      if (lastRow < 2) {
        return jsonOutput_({
          success: true,
          sheetName: sheet.getName(),
          regions: [],
          summary: { totalDesa: 0, totalKabupaten: 0, totalKecamatan: 0, emptyPkbCount: 0, updatedDesaCount: 0 },
        });
      }

      const headers = sheet.getRange(1, 1, 1, lastCol).getDisplayValues()[0];
      const meta = detectColumns_(headers);
      const numCols = Math.min(meta.maxMetaCol, lastCol);
      const values = sheet.getRange(2, 1, lastRow - 1, numCols).getDisplayValues();
      const ketValues = (meta.keteranganCol && meta.keteranganCol <= lastCol)
        ? sheet.getRange(2, meta.keteranganCol, lastRow - 1, 1).getDisplayValues()
        : null;
      const regions = [];
      const kabSet = {};
      const kecSet = {};
      let emptyPkbCount = 0;
      let updatedDesaCount = 0;

      const getVal = function (row, colIndex) {
        if (!colIndex || colIndex > row.length) return '';
        return String(row[colIndex - 1] || '').trim();
      };

      for (let i = 0; i < values.length; i++) {
        const row = values[i];
        const kab = getVal(row, meta.kabupatenCol);
        const kodeKec = getVal(row, meta.kodeKecamatanCol);
        const kec = getVal(row, meta.kecamatanCol);
        const kodeDesa = getVal(row, meta.kodeDesaCol);
        const desa = getVal(row, meta.desaCol);
        const pkb = getVal(row, meta.pkbCol);
        const nip = getVal(row, meta.nipCol);
        const ket = ketValues ? String(ketValues[i][0] || '').trim() : '';
        const isUpdated = ket !== '';

        if (!kab && !kec && !desa) {
          continue;
        }

        const rowIndex = i + 2;
        regions.push({
          rowIndex: rowIndex,
          kabupaten: kab,
          kodeKecamatan: kodeKec,
          kecamatan: kec,
          kodeDesa: kodeDesa,
          desa: desa,
          pkb: pkb,
          nip: nip,
          keterangan: ket,
          isUpdated: isUpdated,
        });

        if (kab) kabSet[kab] = true;
        if (kab || kec) kecSet[kab + '||' + kec] = true;
        if (!pkb) emptyPkbCount++;
        if (isUpdated) updatedDesaCount++;
      }

      return jsonOutput_({
        success: true,
        sheetName: sheet.getName(),
        regions: regions,
        summary: {
          totalDesa: regions.length,
          totalKabupaten: Object.keys(kabSet).length,
          totalKecamatan: Object.keys(kecSet).length,
          emptyPkbCount: emptyPkbCount,
          updatedDesaCount: updatedDesaCount,
        },
      });
    }

    if (action === 'getRow') {
      const rowIndex = parseInt(params.rowIndex, 10);
      if (!rowIndex || rowIndex < 2 || rowIndex > lastRow) {
        return jsonOutput_({
          success: false,
          error: 'Nomor baris tidak valid atau di luar jangkauan sheet.',
        });
      }

      const data = buildRowResponse_(sheet, rowIndex, lastCol);
      data.success = true;
      return jsonOutput_(data);
    }

    return jsonOutput_({
      success: false,
      error: 'Action GET tidak dikenali: ' + action,
    });
  } catch (err) {
    return jsonOutput_({
      success: false,
      error: err && err.message ? err.message : String(err),
    });
  }
}

function buildRowResponse_(sheet, rowIndex, lastCol, precomputed) {
  precomputed = precomputed || {};
  const lastRow = sheet.getLastRow();
  const headers = (Array.isArray(precomputed.headers) && precomputed.headers.length === lastCol)
    ? precomputed.headers
    : sheet.getRange(1, 1, 1, lastCol).getDisplayValues()[0];
  const meta = precomputed.meta || detectColumns_(headers);
  const rowRange = sheet.getRange(rowIndex, 1, 1, lastCol);
  const rowVals = rowRange.getDisplayValues()[0];
  const rowBgs = rowRange.getBackgrounds()[0];

  const getVal = function (colIndex) {
    if (!colIndex || colIndex > rowVals.length) return '';
    return String(rowVals[colIndex - 1] || '').trim();
  };

  const kabupatenVal = getVal(meta.kabupatenCol);
  const kecamatanVal = getVal(meta.kecamatanCol);
  const targetsMap = precomputed.targetsMap !== undefined
    ? precomputed.targetsMap
    : getValidationTargetsForKecamatan_(headers, kabupatenVal, kecamatanVal);
  const kecamatanVillages = [];
  const validationMap = evaluateKecamatanValidation_(
    sheet,
    lastRow,
    lastCol,
    meta,
    rowIndex,
    kabupatenVal,
    kecamatanVal,
    targetsMap,
    null,
    precomputed.kecRowIndices || null,
    null,
    kecamatanVillages
  );

  const columns = [];

  for (let c = 0; c < lastCol; c++) {
    const colIndex = c + 1;
    const header = String(headers[c] || '').trim();
    const value = String(rowVals[c] !== undefined && rowVals[c] !== null ? rowVals[c] : '');
    const bgColor = String(rowBgs[c] || '').trim().toLowerCase();
    const isIdentity = meta.identityCols.indexOf(colIndex) !== -1;
    const isSystem = colIndex === meta.keteranganCol;
    const isPkb = colIndex === meta.pkbCol || colIndex === meta.nipCol;
    const role = isIdentity ? 'identity' : (isSystem ? 'system' : (isPkb ? 'pkb' : 'indicator'));

    columns.push({
      colIndex: colIndex,
      colLetter: colIndexToLetter_(colIndex),
      header: header || ('Kolom ' + colIndexToLetter_(colIndex)),
      value: value,
      bgColor: bgColor,
      colorGroup: classifyColorGroup_(bgColor),
      role: role,
      editable: role === 'pkb' || role === 'indicator',
      validation: validationMap[String(colIndex)] || null,
    });
  }

  const ketVal = getVal(meta.keteranganCol);

  return {
    sheetName: sheet.getName(),
    rowIndex: rowIndex,
    kabupaten: kabupatenVal,
    kodeKecamatan: getVal(meta.kodeKecamatanCol),
    kecamatan: kecamatanVal,
    kodeDesa: getVal(meta.kodeDesaCol),
    desa: getVal(meta.desaCol),
    pkb: getVal(meta.pkbCol),
    nip: getVal(meta.nipCol),
    keterangan: ketVal,
    isUpdated: ketVal !== '',
    hasValidationTab: Boolean(targetsMap),
    kecamatanVillages: kecamatanVillages,
    lockedColumns: meta.lockedCols,
    columns: columns,
  };
}

function doPost(e) {
  const lock = LockService.getScriptLock();
  let lockAcquired = false;
  try {
    const raw = (e && e.postData && e.postData.contents) ? e.postData.contents : '{}';
    const payload = JSON.parse(raw);
    const action = String(payload.action || '').trim();

    if (action !== 'updateRow') {
      return jsonOutput_({
        success: false,
        error: 'Action POST tidak dikenali: ' + action,
      });
    }

    const rowIndex = parseInt(payload.rowIndex, 10);
    const sheet = getTargetSheet_();
    const initialLastRow = sheet.getLastRow();
    const initialLastCol = sheet.getLastColumn();

    if (!rowIndex || rowIndex < 2 || rowIndex > initialLastRow) {
      return jsonOutput_({
        success: false,
        error: 'Nomor baris tidak valid atau tidak ditemukan di Spreadsheet.',
      });
    }

    /* Baca metadata & target kecamatan sebelum lock agar durasi penguncian sesingkat mungkin */
    let headers = sheet.getRange(1, 1, 1, initialLastCol).getDisplayValues()[0];
    let meta = detectColumns_(headers);
    const targetsMap = getValidationTargetsForKecamatan_(headers, payload.kabupaten, payload.kecamatan);

    lockAcquired = lock.tryLock(28000);
    if (!lockAcquired) {
      return jsonOutput_({
        success: false,
        code: 'LOCK_BUSY',
        error: 'Antrean simpan ke Google Spreadsheet sedang padat karena banyak petugas menyimpan bersamaan. Silakan klik Simpan Perubahan lagi dalam beberapa detik.',
      });
    }

    const currentLastRow = sheet.getLastRow();
    const currentLastCol = sheet.getLastColumn();
    if (rowIndex > currentLastRow) {
      return jsonOutput_({
        success: false,
        error: 'Nomor baris tidak valid atau tidak ditemukan di Spreadsheet.',
      });
    }

    if (currentLastCol !== headers.length) {
      headers = sheet.getRange(1, 1, 1, currentLastCol).getDisplayValues()[0];
      meta = detectColumns_(headers);
    }

    const rowVals = sheet.getRange(rowIndex, 1, 1, currentLastCol).getDisplayValues()[0];

    const getIdentityVal = function (colIndex) {
      if (!colIndex || colIndex > rowVals.length) return '';
      return normalizeIdentity_(rowVals[colIndex - 1]);
    };

    /* Verifikasi ulang identitas desa di baris tersebut agar aman jika ada baris yang bergeser */
    if (
      getIdentityVal(meta.kabupatenCol) !== normalizeIdentity_(payload.kabupaten) ||
      getIdentityVal(meta.kecamatanCol) !== normalizeIdentity_(payload.kecamatan) ||
      getIdentityVal(meta.desaCol) !== normalizeIdentity_(payload.desa)
    ) {
      return jsonOutput_({
        success: false,
        error: 'Baris desa berubah atau tidak cocok dengan Spreadsheet. Klik "Segarkan Data" lalu pilih desa lagi.',
      });
    }

    const confirmNoChanges = Boolean(payload.confirmNoChanges);
    const updates = payload.updates || {};
    let updatedCount = 0;
    let pkbUpdated = false;
    const changedCols = [];
    const writtenValuesMap = {};

    Object.keys(updates).forEach(function (key) {
      const colIndex = parseInt(key, 10);
      if (!colIndex || colIndex < 1 || colIndex > currentLastCol || meta.lockedCols.indexOf(colIndex) !== -1) {
        return;
      }

      const cell = sheet.getRange(rowIndex, colIndex);
      const headerNorm = normalizeIdentity_(headers[colIndex - 1]);
      const rawVal = updates[key] === null || updates[key] === undefined ? '' : String(updates[key]).trim();

      /* Pastikan kolom NIP selalu berformat Plain Text (@) agar 18 digit tidak berubah menjadi notasi ilmiah */
      if ((meta.nipCol && colIndex === meta.nipCol) || headerNorm === 'NIP') {
        cell.setNumberFormat('@');
        cell.setValue(rawVal);
      } else {
        cell.setValue(rawVal);
      }

      if (colIndex === meta.pkbCol || colIndex === meta.nipCol || headerNorm === 'NAMA PKB' || headerNorm === 'PKB' || headerNorm === 'NIP') {
        pkbUpdated = true;
      }
      changedCols.push(colIndex);
      writtenValuesMap[String(colIndex)] = rawVal;
      updatedCount++;
    });

    if (updatedCount === 0 && !confirmNoChanges) {
      return jsonOutput_({
        success: false,
        error: 'Tidak ada kolom valid (kolom PKB/NIP/indikator) untuk diperbarui.',
      });
    }

    if (updatedCount === 0 && confirmNoChanges) {
      const existingKet = (meta.keteranganCol && meta.keteranganCol <= rowVals.length)
        ? String(rowVals[meta.keteranganCol - 1] || '').trim()
        : '';
      if (existingKet !== '') {
        return jsonOutput_({
          success: false,
          error: 'Desa ini sudah tercatat pernah diperbarui sebelumnya.',
        });
      }

      const rowBgsForConfirm = sheet.getRange(rowIndex, 1, 1, currentLastCol).getBackgrounds()[0];
      let redCountForConfirm = 0;
      for (let c = 0; c < currentLastCol; c++) {
        const colIdx = c + 1;
        const isIdentity = meta.identityCols.indexOf(colIdx) !== -1;
        const isSystem = colIdx === meta.keteranganCol;
        const isPkb = colIdx === meta.pkbCol || colIdx === meta.nipCol;
        if (!isIdentity && !isSystem && !isPkb && classifyColorGroup_(rowBgsForConfirm[c]) === 'red') {
          redCountForConfirm++;
        }
      }

      if (redCountForConfirm > 0) {
        return jsonOutput_({
          success: false,
          error: 'Konfirmasi tidak dapat dilakukan karena masih ada ' + redCountForConfirm + ' indikator berwarna merah pada desa ini. Silakan perbarui indikator merah terlebih dahulu.',
        });
      }
    }

    const validatedChangedCols = changedCols.filter(function (c) {
      return (targetsMap && Object.prototype.hasOwnProperty.call(targetsMap, String(c)))
        || (meta.kie132Col && c === meta.kie132Col);
    });
    if (
      pkbUpdated
      && meta.kie132Col
      && meta.kie132Col >= 1
      && meta.kie132Col <= currentLastCol
      && validatedChangedCols.indexOf(meta.kie132Col) === -1
    ) {
      validatedChangedCols.push(meta.kie132Col);
    }
    const validationResults = [];
    const statusByCol = {};
    let kecRowIndices = null;

    if (validatedChangedCols.length > 0) {
      kecRowIndices = getKecamatanRowIndices_(sheet, currentLastRow, meta, payload.kabupaten, payload.kecamatan);
      const rowGroups = groupContiguousRanges_(kecRowIndices);
      const evalMap = evaluateKecamatanValidation_(
        sheet,
        currentLastRow,
        currentLastCol,
        meta,
        rowIndex,
        payload.kabupaten,
        payload.kecamatan,
        targetsMap,
        validatedChangedCols,
        kecRowIndices,
        writtenValuesMap
      );

      validatedChangedCols.forEach(function (ci) {
        const info = evalMap[String(ci)];
        if (!info) return;
        const color = info.matched ? COLOR_VALID_GREEN : COLOR_INVALID_RED;
        if (info.ruleType === 'per_pkb' && Array.isArray(info._colorGroups)) {
          info._colorGroups.forEach(function (cg) {
            groupContiguousRanges_(cg.rowIndices).forEach(function (g) {
              sheet.getRange(g.startRow, ci, g.numRows, 1).setBackground(cg.color);
            });
          });
          statusByCol[ci] = info.matched ? 'Sesuai PKB -> Hijau' : 'Belum Sesuai PKB -> Merah';
        } else {
          rowGroups.forEach(function (g) {
            sheet.getRange(g.startRow, ci, g.numRows, 1).setBackground(color);
          });
          statusByCol[ci] = info.matched ? 'Sesuai -> Hijau' : 'Belum Sesuai -> Merah';
        }
        validationResults.push({
          colIndex: ci,
          colLetter: colIndexToLetter_(ci),
          header: String(headers[ci - 1] || '').trim(),
          target: info.target,
          total: info.kecamatanTotal,
          diff: info.diff,
          matched: info.matched,
          color: color,
        });
      });
    }

    const updatedAt = Utilities.formatDate(new Date(), 'Asia/Jakarta', 'dd/MM/yyyy HH:mm');
    changedCols.sort(function (a, b) { return a - b; });
    const changedLabels = changedCols.map(function (c) {
      const letter = colIndexToLetter_(c);
      return statusByCol[c] ? (letter + ' (' + statusByCol[c] + ')') : letter;
    });
    const ketCol = ensureKeteranganColumn_(sheet, headers, meta);
    const ketCell = sheet.getRange(rowIndex, ketCol);
    ketCell.setNumberFormat('@');
    if (updatedCount === 0 && confirmNoChanges) {
      ketCell.setValue('Sudah Dicek / Sesuai (' + updatedAt + ')');
    } else {
      ketCell.setValue('Sudah Diubah (' + updatedAt + ') | Kolom: ' + changedLabels.join(', '));
    }
    ketCell.setBackground('#e0f2fe');

    SpreadsheetApp.flush();
    const freshLastCol = sheet.getLastColumn();

    /* Lepas lock segera setelah selesai menulis agar petugas lain tidak menunggu lama */
    if (lockAcquired) {
      lock.releaseLock();
      lockAcquired = false;
    }

    const fresh = buildRowResponse_(sheet, rowIndex, freshLastCol, {
      headers: freshLastCol === headers.length ? headers : null,
      meta: freshLastCol === headers.length ? meta : null,
      targetsMap: targetsMap,
      kecRowIndices: kecRowIndices,
    });
    fresh.success = true;
    fresh.confirmed = Boolean(updatedCount === 0 && confirmNoChanges);
    fresh.updatedCount = updatedCount;
    fresh.pkbUpdated = pkbUpdated;
    fresh.validationResults = validationResults;
    fresh.updatedAt = Utilities.formatDate(new Date(), 'Asia/Jakarta', 'dd/MM/yyyy HH:mm:ss');

    return jsonOutput_(fresh);
  } catch (err) {
    return jsonOutput_({
      success: false,
      error: err && err.message ? err.message : String(err),
    });
  } finally {
    if (lockAcquired) {
      try {
        lock.releaseLock();
      } catch (ignore) {}
    }
  }
}
