document.addEventListener('DOMContentLoaded', function () {
  const cfg = window.PrintCalculatorConfig;
  if (!cfg) return;

  const CSRF_TOKEN = cfg.csrfToken || '';
  const ROUTES = cfg.routes;
  let state = cfg.initialState;
  const openInvoiceIds = new Set();

  const els = {
    operationNumber: document.getElementById('operationNumber'),
    customerName: document.getElementById('customerName'),
    customersDatalist: document.getElementById('customersDatalist'),
    modelCode: document.getElementById('modelCode'),
    ajaxErrorAlert: document.getElementById('ajaxErrorAlert'),
    ajaxErrorText: document.getElementById('ajaxErrorText'),

    printType: document.getElementById('printType'),
    addPrintTypeBtn: document.getElementById('addPrintTypeBtn'),
    newPrintTypeBox: document.getElementById('newPrintTypeBox'),
    newPrintTypeName: document.getElementById('newPrintTypeName'),
    newPrintTypePrice: document.getElementById('newPrintTypePrice'),
    saveNewPrintTypeBtn: document.getElementById('saveNewPrintTypeBtn'),
    cancelNewPrintTypeBtn: document.getElementById('cancelNewPrintTypeBtn'),

    meterPrice: document.getElementById('meterPrice'),
    paperWidth: document.getElementById('paperWidth'),
    wastePercent: document.getElementById('wastePercent'),
    pieceLength: document.getElementById('pieceLength'),
    pieceWidth: document.getElementById('pieceWidth'),
    quantity: document.getElementById('quantity'),
    pieceNotes: document.getElementById('pieceNotes'),
    pieceImageDropzone: document.getElementById('pieceImageDropzone'),
    imageCompressionBadge: document.getElementById('imageCompressionBadge'),
    enablePress: document.getElementById('enablePress'),
    pressConditionType: document.getElementById('pressConditionType'),
    pressThreshold: document.getElementById('pressThreshold'),
    pressThresholdUnit: document.getElementById('pressThresholdUnit'),
    pressPrice: document.getElementById('pressPrice'),
    pressPriceBelow: document.getElementById('pressPriceBelow'),
    pressSettingsWrapper: document.getElementById('pressSettingsWrapper'),
    rollWidthAlert: document.getElementById('rollWidthAlert'),
    alertPaperWidth: document.getElementById('alertPaperWidth'),

    resPrintType: document.getElementById('resPrintType'),
    resPaperWidth: document.getElementById('resPaperWidth'),
    resMeterArea: document.getElementById('resMeterArea'),
    resCm2Price: document.getElementById('resCm2Price'),
    resPieceArea: document.getElementById('resPieceArea'),
    resBaseCost: document.getElementById('resBaseCost'),
    resWastePercent: document.getElementById('resWastePercent'),
    resWasteCost: document.getElementById('resWasteCost'),
    resPrintWithWaste: document.getElementById('resPrintWithWaste'),
    resPressCost: document.getElementById('resPressCost'),
    resUnitTotal: document.getElementById('resUnitTotal'),
    resQty: document.getElementById('resQty'),
    resGrandTotal: document.getElementById('resGrandTotal'),
    pressStatusBadge: document.getElementById('pressStatusBadge'),

    addToListBtn: document.getElementById('addToListBtn'),
    resetCalcBtn: document.getElementById('resetCalcBtn'),
    clearTableBtn: document.getElementById('clearTableBtn'),
    newOperationBtn: document.getElementById('newOperationBtn'),
    calcHistoryBody: document.getElementById('calcHistoryBody'),
    calcHistoryFoot: document.getElementById('calcHistoryFoot'),
    emptyHistoryRow: document.getElementById('emptyHistoryRow'),
    tableTotalSum: document.getElementById('tableTotalSum'),
    savedOperationsBody: document.getElementById('savedOperationsBody'),
    emptyOperationsRow: document.getElementById('emptyOperationsRow'),
    clearOperationsBtn: document.getElementById('clearOperationsBtn'),
  };

  function showError(msg) {
    if (!msg) {
      els.ajaxErrorAlert.classList.add('d-none');
      els.ajaxErrorText.textContent = '';
      return;
    }
    els.ajaxErrorText.textContent = msg;
    els.ajaxErrorAlert.classList.remove('d-none');
  }

  async function withButtonLoader(btn, asyncFn, loadingText = null) {
    if (!btn || btn.disabled) return;
    const originalHtml = btn.innerHTML;
    const isIconOnly = btn.classList.contains('btn-icon');
    btn.disabled = true;
    btn.innerHTML = isIconOnly || !loadingText
      ? '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>'
      : `<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span><span class="ms-25 align-middle">${loadingText}</span>`;
    try {
      return await asyncFn();
    } finally {
      if (document.body.contains(btn)) {
        btn.disabled = false;
        btn.innerHTML = originalHtml;
        if (window.feather) {
          window.feather.replace();
        }
      }
    }
  }

  async function apiRequest(url, method = 'GET', body = null) {
    showError(null);
    const isFormData = body instanceof FormData;
    const headers = {
      Accept: 'application/json',
      'X-CSRF-TOKEN': CSRF_TOKEN,
    };
    if (!isFormData) {
      headers['Content-Type'] = 'application/json';
    }
    const options = { method, headers };
    if (body !== null) {
      options.body = isFormData ? body : JSON.stringify(body);
    }
    const res = await fetch(url, options);
    const data = await res.json().catch(() => ({}));
    if (!res.ok) {
      const firstError = data?.errors ? Object.values(data.errors)[0]?.[0] : data?.message;
      showError(firstError || 'حدث خطأ أثناء الاتصال بالخادم.');
      throw new Error(firstError || 'Request failed');
    }
    return data;
  }

  function applyState(newState, syncMetaInputs = true) {
    state = newState;
    renderCustomersDatalist();
    if (syncMetaInputs && state.draft) {
      els.operationNumber.value = state.draft.operation_number;
      els.customerName.value = state.draft.customer ? state.draft.customer.name : '';
      els.modelCode.value = state.draft.model_code || '';
    }
    renderTable();
    renderSavedOperations();
  }

  function renderCustomersDatalist() {
    els.customersDatalist.innerHTML = '';
    (state.customers || []).forEach((c) => {
      const opt = document.createElement('option');
      opt.value = c.name;
      els.customersDatalist.appendChild(opt);
    });
  }

  function applyMaterialSettings(material) {
    if (!material) return;
    const s = material.setting || {};
    els.meterPrice.value = s.meter_price ?? material.meter_price ?? 200;
    els.paperWidth.value = s.paper_width ?? material.paper_width ?? 60;
    els.wastePercent.value = s.waste_percent ?? 10;
    els.enablePress.checked = s.enable_press !== undefined ? Boolean(s.enable_press) : true;
    els.pressConditionType.value = s.press_condition_type || 'area';
    els.pressThreshold.value = s.press_threshold ?? 250;
    els.pressPrice.value = s.press_price_above ?? 15;
    els.pressPriceBelow.value = s.press_price_below ?? 1;
  }

  function renderPrintTypeSelect(selectName = null) {
    const materials = state.materials || [];
    const currentVal = selectName || els.printType.value;
    els.printType.innerHTML = '';
    materials.forEach((mat) => {
      const opt = document.createElement('option');
      opt.value = mat.name;
      opt.textContent = mat.name;
      els.printType.appendChild(opt);
    });

    const target = materials.find((m) => m.name === currentVal) || materials[0];
    if (target) {
      els.printType.value = target.name;
      applyMaterialSettings(target);
    }
  }

  function num(el, fallback = 0) {
    const val = parseFloat(el.value);
    return Number.isFinite(val) && val >= 0 ? val : fallback;
  }

  function fmt(value, decimals = 2) {
    return Number(value).toLocaleString('en-US', {
      minimumFractionDigits: decimals,
      maximumFractionDigits: decimals,
    });
  }

  function escapeHtml(str) {
    return String(str)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;');
  }

  function compute() {
    const printType = els.printType.value || 'DTF';
    const meterPrice = num(els.meterPrice, 0);
    const paperWidth = Math.max(num(els.paperWidth, 60), 1);
    const wastePercent = num(els.wastePercent, 10);
    const length = num(els.pieceLength, 0);
    const width = num(els.pieceWidth, 0);
    const qty = Math.max(parseInt(els.quantity.value, 10) || 1, 1);

    const meterArea = paperWidth * 100;
    const cm2Price = meterPrice / meterArea;
    const pieceArea = length * width;
    const baseCost = pieceArea * cm2Price;
    const wasteCost = baseCost * (wastePercent / 100);
    const printWithWaste = baseCost + wasteCost;

    const pressEnabled = els.enablePress.checked;
    const conditionType = els.pressConditionType.value;
    const threshold = num(els.pressThreshold, 0);
    const pressPriceAbove = num(els.pressPrice, 0);
    const pressPriceBelow = num(els.pressPriceBelow, 1);

    els.pressThresholdUnit.textContent = conditionType === 'area' ? 'سم²' : 'سم';
    els.pressSettingsWrapper.style.opacity = pressEnabled ? '1' : '0.5';

    const metricValue = conditionType === 'area' ? pieceArea : Math.max(length, width);
    const isAboveThreshold = metricValue > threshold;

    let appliedPressCost = 0;
    if (pressEnabled && pieceArea > 0) {
      appliedPressCost = isAboveThreshold ? pressPriceAbove : pressPriceBelow;
    }

    const unitTotal = printWithWaste + appliedPressCost;
    const grandTotal = unitTotal * qty;

    els.resPrintType.textContent = printType;
    els.resPaperWidth.textContent = fmt(paperWidth, 0);
    els.resMeterArea.textContent = fmt(meterArea, 0) + ' سم²';
    els.resCm2Price.textContent = fmt(cm2Price, 4) + ' ج.م';
    els.resPieceArea.textContent = fmt(pieceArea, 2) + ' سم²';
    els.resBaseCost.textContent = fmt(baseCost) + ' ج.م';
    els.resWastePercent.textContent = fmt(wastePercent, 1);
    els.resWasteCost.textContent = '+ ' + fmt(wasteCost) + ' ج.م';
    els.resPrintWithWaste.textContent = fmt(printWithWaste) + ' ج.م';
    els.resPressCost.textContent = appliedPressCost > 0 ? '+ ' + fmt(appliedPressCost) + ' ج.م' : '0.00 ج.م';
    els.resUnitTotal.textContent = fmt(unitTotal) + ' ج.م';
    els.resQty.textContent = qty;
    els.resGrandTotal.textContent = fmt(grandTotal) + ' ج.م';

    els.pressStatusBadge.className = 'badge rounded-pill';
    if (!pressEnabled) {
      els.pressStatusBadge.classList.add('badge-light-secondary');
      els.pressStatusBadge.textContent = 'الكبس معطل';
    } else if (pieceArea <= 0) {
      els.pressStatusBadge.classList.add('badge-light-secondary');
      els.pressStatusBadge.textContent = 'أدخل المقاس';
    } else if (isAboveThreshold) {
      els.pressStatusBadge.classList.add('badge-light-success');
      els.pressStatusBadge.textContent = `كبس أكبر من الحد (+${fmt(appliedPressCost)})`;
    } else {
      els.pressStatusBadge.classList.add('badge-light-info');
      els.pressStatusBadge.textContent = `كبس أقل من الحد (+${fmt(appliedPressCost)})`;
    }

    els.alertPaperWidth.textContent = fmt(paperWidth, 0);
    if (length > paperWidth && width > paperWidth) {
      els.rollWidthAlert.classList.remove('d-none');
    } else {
      els.rollWidthAlert.classList.add('d-none');
    }

    return {
      print_type: printType,
      meter_price: meterPrice,
      paper_width: paperWidth,
      waste_percent: wastePercent,
      length,
      width,
      piece_area: pieceArea,
      quantity: qty,
      print_with_waste: printWithWaste,
      press_cost: appliedPressCost,
      unit_total: unitTotal,
      grand_total: grandTotal,
    };
  }

  function renderTable() {
    const draft = state.draft || { items: [], total: 0 };
    const items = draft.items || [];

    if (items.length === 0) {
      els.calcHistoryBody.innerHTML = '';
      els.calcHistoryBody.appendChild(els.emptyHistoryRow);
      els.calcHistoryFoot.classList.add('d-none');
      els.clearTableBtn.classList.add('d-none');
      return;
    }

    els.calcHistoryBody.innerHTML = '';
    const opNumDisplay = els.operationNumber.value || draft.operation_number;
    const customerDisplay = (els.customerName.value || '').trim() || '-';

    items.forEach((item, index) => {
      const tr = document.createElement('tr');
      tr.innerHTML = `
        <td>${index + 1}</td>
        <td class="fw-bolder">#${escapeHtml(opNumDisplay)}</td>
        <td>${escapeHtml(customerDisplay)}</td>
        <td><span class="badge badge-light-primary">${escapeHtml(item.print_type)}</span></td>
        <td>${fmt(item.length, 1)} × ${fmt(item.width, 1)} سم</td>
        <td>${fmt(item.piece_area, 1)} سم²</td>
        <td>${item.quantity}</td>
        <td>${fmt(item.print_with_waste)} ج.م</td>
        <td>${fmt(item.press_cost)} ج.م</td>
        <td class="fw-bolder">${fmt(item.unit_total)} ج.م</td>
        <td class="fw-bolder text-primary">${fmt(item.grand_total)} ج.م</td>
        <td class="small text-muted">${item.notes ? escapeHtml(item.notes) : '-'}</td>
        <td>
          <button type="button" class="btn btn-sm btn-icon btn-outline-danger remove-row-btn" data-item-id="${item.id}">
            ×
          </button>
        </td>
      `;
      els.calcHistoryBody.appendChild(tr);
    });

    els.tableTotalSum.textContent = fmt(draft.total) + ' ج.م';
    els.calcHistoryFoot.classList.remove('d-none');
    els.clearTableBtn.classList.remove('d-none');
  }

  function renderSavedOperations() {
    const invoices = state.savedInvoices || [];
    if (invoices.length === 0) {
      els.savedOperationsBody.innerHTML = '';
      els.savedOperationsBody.appendChild(els.emptyOperationsRow);
      els.clearOperationsBtn.classList.add('d-none');
      return;
    }

    els.savedOperationsBody.innerHTML = '';
    invoices.forEach((inv) => {
      const isOpen = openInvoiceIds.has(inv.id);
      const items = Array.isArray(inv.items) ? inv.items : [];
      const customerName = inv.customer ? inv.customer.name : '-';

      const tr = document.createElement('tr');
      tr.className = 'op-summary-row';
      tr.dataset.invoiceId = inv.id;
      tr.innerHTML = `
        <td class="fw-bolder">
          <span class="op-chevron me-50 text-muted">${isOpen ? '▾' : '▸'}</span>
          #${escapeHtml(inv.operation_number)}
        </td>
        <td>${escapeHtml(customerName)}</td>
        <td>${escapeHtml(inv.model_code || '-')}</td>
        <td>${items.length}</td>
        <td class="fw-bolder text-primary">${fmt(inv.total)} ج.م</td>
        <td>
          <div class="d-flex align-items-center gap-50">
            <button type="button" class="btn btn-sm btn-primary send-to-print-btn" data-invoice-id="${inv.id}">
              تشغيل
            </button>
            <button type="button" class="btn btn-sm btn-icon btn-outline-danger remove-op-btn" data-invoice-id="${inv.id}">
              ×
            </button>
          </div>
        </td>
      `;
      els.savedOperationsBody.appendChild(tr);

      const detailTr = document.createElement('tr');
      detailTr.className = 'op-details-row' + (isOpen ? '' : ' d-none');
      detailTr.dataset.invoiceId = inv.id;

      const rowsHtml = items
        .map(
          (item, i) => `
          <tr>
            <td>${i + 1}</td>
            <td><span class="badge badge-light-primary">${escapeHtml(item.print_type)}</span></td>
            <td>${fmt(item.length, 1)} × ${fmt(item.width, 1)} سم</td>
            <td>${fmt(item.piece_area, 1)} سم²</td>
            <td>${item.quantity}</td>
            <td>${fmt(item.print_with_waste)} ج.م</td>
            <td>${fmt(item.press_cost)} ج.م</td>
            <td class="fw-bolder">${fmt(item.unit_total)} ج.م</td>
            <td class="fw-bolder text-primary">${fmt(item.grand_total)} ج.م</td>
            <td class="small text-muted">${item.notes ? escapeHtml(item.notes) : '-'}</td>
            <td>
              <button type="button" class="btn btn-sm btn-icon btn-outline-danger remove-op-item-btn" data-invoice-id="${inv.id}" data-item-id="${item.id}">
                ×
              </button>
            </td>
          </tr>
        `
        )
        .join('');

      const detailsHtml = `
        <div class="table-responsive">
          <table class="table table-hover mb-0">
            <thead>
              <tr>
                <th>#</th>
                <th>نوع الطباعة</th>
                <th>المقاس (طول × عرض)</th>
                <th>المساحة</th>
                <th>الكمية</th>
                <th>طباعة + هدر</th>
                <th>الكبس</th>
                <th>سعر القطعة</th>
                <th>الإجمالي</th>
                <th>ملاحظات</th>
                <th>حذف</th>
              </tr>
            </thead>
            <tbody>${rowsHtml}</tbody>
            <tfoot>
              <tr class="table-light fw-bolder">
                <td colspan="9" class="text-end">إجمالي الجدول الكلي:</td>
                <td colspan="2" class="text-primary fs-5">${fmt(inv.total)} ج.م</td>
              </tr>
            </tfoot>
          </table>
        </div>
      `;

      detailTr.innerHTML = `<td colspan="6" class="p-0">${detailsHtml}</td>`;
      els.savedOperationsBody.appendChild(detailTr);
    });
    els.clearOperationsBtn.classList.remove('d-none');
  }

  els.printType.addEventListener('change', () => {
    const selected = (state.materials || []).find((m) => m.name === els.printType.value);
    applyMaterialSettings(selected);
    compute();
  });

  let materialUpdateTimer = null;
  function getCurrentMaterialSettingsPayload() {
    return {
      meter_price: num(els.meterPrice, 0),
      paper_width: Math.max(num(els.paperWidth, 60), 1),
      waste_percent: num(els.wastePercent, 10),
      enable_press: els.enablePress.checked,
      press_condition_type: els.pressConditionType.value,
      press_threshold: num(els.pressThreshold, 0),
      press_price_above: num(els.pressPrice, 0),
      press_price_below: num(els.pressPriceBelow, 1),
    };
  }

  function syncSelectedMaterialToDb() {
    const selected = (state.materials || []).find((m) => m.name === els.printType.value);
    if (!selected) return;
    const payload = getCurrentMaterialSettingsPayload();
    selected.meter_price = payload.meter_price;
    selected.paper_width = payload.paper_width;
    selected.setting = { ...(selected.setting || {}), ...payload };

    clearTimeout(materialUpdateTimer);
    materialUpdateTimer = setTimeout(async () => {
      try {
        const data = await apiRequest(`${ROUTES.materialsUpdateBase}/${selected.id}`, 'PUT', payload);
        state.materials = data.materials;
      } catch (e) {}
    }, 450);
  }

  [
    els.meterPrice,
    els.paperWidth,
    els.wastePercent,
    els.enablePress,
    els.pressConditionType,
    els.pressThreshold,
    els.pressPrice,
    els.pressPriceBelow,
  ].forEach((el) => {
    el.addEventListener('input', syncSelectedMaterialToDb);
    el.addEventListener('change', syncSelectedMaterialToDb);
  });

  els.addPrintTypeBtn.addEventListener('click', () => {
    els.newPrintTypeBox.classList.toggle('d-none');
    els.newPrintTypeName.focus();
  });

  els.cancelNewPrintTypeBtn.addEventListener('click', () => {
    els.newPrintTypeBox.classList.add('d-none');
    els.newPrintTypeName.value = '';
    els.newPrintTypePrice.value = '';
  });

  els.saveNewPrintTypeBtn.addEventListener('click', () => {
    const name = els.newPrintTypeName.value.trim();
    const price = num(els.newPrintTypePrice, 200);
    if (!name) return;

    withButtonLoader(els.saveNewPrintTypeBtn, async () => {
      try {
        const currentSettings = getCurrentMaterialSettingsPayload();
        const data = await apiRequest(ROUTES.materialsStore, 'POST', {
          ...currentSettings,
          name,
          meter_price: price,
        });
        state.materials = data.materials;
        renderPrintTypeSelect(data.material.name);
        els.newPrintTypeBox.classList.add('d-none');
        els.newPrintTypeName.value = '';
        els.newPrintTypePrice.value = '';
        compute();
      } catch (e) {}
    }, 'جاري الحفظ...');
  });

  document.querySelectorAll('.calc-input').forEach((input) => {
    input.addEventListener('input', compute);
    input.addEventListener('change', compute);
  });

  let metaTimer = null;
  function syncMetaToServer() {
    clearTimeout(metaTimer);
    metaTimer = setTimeout(async () => {
      try {
        const data = await apiRequest(ROUTES.draftMeta, 'POST', {
          operation_number: Math.max(parseInt(els.operationNumber.value, 10) || 1, 1),
          customer_name: els.customerName.value.trim() || null,
          model_code: els.modelCode.value.trim() || null,
        });
        applyState(data, false);
      } catch (e) {}
    }, 450);
  }

  [els.operationNumber, els.customerName, els.modelCode].forEach((el) => {
    el.addEventListener('input', () => {
      renderTable();
      syncMetaToServer();
    });
  });

  let compressedImageFile = null;
  let pieceDropzone = null;
  let isSwappingDropzoneFile = false;

  function formatBytes(bytes) {
    if (!bytes || bytes < 1024) return `${bytes || 0} B`;
    if (bytes < 1024 * 1024) return `${(bytes / 1024).toFixed(1)} KB`;
    return `${(bytes / (1024 * 1024)).toFixed(2)} MB`;
  }

  function canvasToBlob(canvas, type, quality) {
    return new Promise((resolve) => canvas.toBlob(resolve, type, quality));
  }

  async function compressImageToWebp(file) {
    const objectUrl = URL.createObjectURL(file);
    try {
      const img = await new Promise((resolve, reject) => {
        const image = new Image();
        image.onload = () => resolve(image);
        image.onerror = reject;
        image.src = objectUrl;
      });

      const MAX_SIDE = 1280;
      const scale = Math.min(1, MAX_SIDE / Math.max(img.width, img.height));
      const targetW = Math.max(1, Math.round(img.width * scale));
      const targetH = Math.max(1, Math.round(img.height * scale));

      const canvas = document.createElement('canvas');
      canvas.width = targetW;
      canvas.height = targetH;
      const ctx = canvas.getContext('2d');
      ctx.imageSmoothingEnabled = true;
      ctx.imageSmoothingQuality = 'high';
      ctx.drawImage(img, 0, 0, targetW, targetH);

      const TARGET_BYTES = 100 * 1024;
      const qualitySteps = [0.72, 0.58, 0.46, 0.36];
      let bestBlob = null;

      for (const q of qualitySteps) {
        const blob = await canvasToBlob(canvas, 'image/webp', q);
        if (!blob) break;
        bestBlob = blob;
        if (blob.size <= TARGET_BYTES) break;
      }

      if (!bestBlob) return file;

      const baseName = (file.name || 'pasted-image').replace(/\.[^/.]+$/, '') || 'image';
      const webpFile = new File([bestBlob], `${baseName}.webp`, {
        type: 'image/webp',
        lastModified: Date.now(),
      });
      webpFile._isCompressedWebp = true;
      return webpFile;
    } finally {
      URL.revokeObjectURL(objectUrl);
    }
  }

  if (window.Dropzone && els.pieceImageDropzone) {
    window.Dropzone.autoDiscover = false;
    pieceDropzone = new window.Dropzone(els.pieceImageDropzone, {
      url: '#',
      autoProcessQueue: false,
      maxFiles: 1,
      acceptedFiles: 'image/*',
      addRemoveLinks: true,
      dictRemoveFile: 'حذف الصورة',
      dictInvalidFileType: 'يرجى اختيار ملف صورة صالح.',
      thumbnailWidth: 120,
      thumbnailHeight: 120,
      init() {
        this.on('addedfile', async (file) => {
          if (this.files.length > 1) {
            this.files.slice(0, -1).forEach((oldFile) => {
              isSwappingDropzoneFile = true;
              this.removeFile(oldFile);
              isSwappingDropzoneFile = false;
            });
          }

          if (file._isCompressedWebp) {
            compressedImageFile = file;
            return;
          }

          const originalSize = file.size;
          try {
            const webpFile = await compressImageToWebp(file);
            if (!this.files.includes(file)) return;

            isSwappingDropzoneFile = true;
            this.removeFile(file);
            isSwappingDropzoneFile = false;

            this.addFile(webpFile);

            if (els.imageCompressionBadge) {
              els.imageCompressionBadge.textContent = `WebP: ${formatBytes(originalSize)} → ${formatBytes(webpFile.size)}`;
              els.imageCompressionBadge.classList.remove('d-none');
            }
          } catch (err) {
            compressedImageFile = file;
          }
        });

        this.on('removedfile', () => {
          if (isSwappingDropzoneFile) return;
          compressedImageFile = null;
          if (els.imageCompressionBadge) {
            els.imageCompressionBadge.classList.add('d-none');
            els.imageCompressionBadge.textContent = '';
          }
        });
      },
    });
  }

  document.addEventListener('paste', (e) => {
    if (!pieceDropzone || !e.clipboardData) return;

    let pastedFile = null;
    const items = Array.from(e.clipboardData.items || []);
    const imageItem = items.find((item) => item.type && item.type.startsWith('image/'));
    if (imageItem) {
      pastedFile = imageItem.getAsFile();
    } else if (e.clipboardData.files && e.clipboardData.files.length > 0) {
      pastedFile = Array.from(e.clipboardData.files).find((f) => f.type && f.type.startsWith('image/')) || null;
    }

    if (!pastedFile) return;

    e.preventDefault();
    const namedFile = new File([pastedFile], pastedFile.name || `clipboard-${Date.now()}.png`, {
      type: pastedFile.type || 'image/png',
    });
    pieceDropzone.removeAllFiles(true);
    pieceDropzone.addFile(namedFile);
  });

  els.addToListBtn.addEventListener('click', async () => {
    const current = compute();
    if (current.piece_area <= 0) return;

    const formData = new FormData();
    Object.entries(current).forEach(([k, v]) => formData.append(k, v));
    formData.append('operation_number', Math.max(parseInt(els.operationNumber.value, 10) || 1, 1));
    if (els.customerName.value.trim()) {
      formData.append('customer_name', els.customerName.value.trim());
    }
    if (els.modelCode.value.trim()) {
      formData.append('model_code', els.modelCode.value.trim());
    }
    if (els.pieceNotes && els.pieceNotes.value.trim()) {
      formData.append('notes', els.pieceNotes.value.trim());
    }
    if (compressedImageFile) {
      formData.append('image', compressedImageFile, compressedImageFile.name);
    }

    withButtonLoader(els.addToListBtn, async () => {
      try {
        const data = await apiRequest(ROUTES.draftItemsStore, 'POST', formData);
        if (pieceDropzone) {
          pieceDropzone.removeAllFiles(true);
        }
        compressedImageFile = null;
        if (els.pieceNotes) {
          els.pieceNotes.value = '';
        }
        if (els.imageCompressionBadge) {
          els.imageCompressionBadge.classList.add('d-none');
          els.imageCompressionBadge.textContent = '';
        }
        applyState(data, true);
      } catch (e) {}
    }, 'جاري الإضافة...');
  });

  els.resetCalcBtn.addEventListener('click', () => {
    els.pieceLength.value = '';
    els.pieceWidth.value = '';
    els.quantity.value = 1;
    if (els.pieceNotes) els.pieceNotes.value = '';
    compute();
  });

  els.clearTableBtn.addEventListener('click', () => {
    withButtonLoader(els.clearTableBtn, async () => {
      try {
        const data = await apiRequest(ROUTES.draftItemsClear, 'DELETE');
        applyState(data, false);
      } catch (e) {}
    }, 'جاري المسح...');
  });

  els.calcHistoryBody.addEventListener('click', (e) => {
    const btn = e.target.closest('.remove-row-btn');
    if (!btn) return;
    const itemId = btn.dataset.itemId;
    withButtonLoader(btn, async () => {
      try {
        const data = await apiRequest(`${ROUTES.draftItemsDeleteBase}/${itemId}`, 'DELETE');
        applyState(data, false);
      } catch (e) {}
    });
  });

  els.newOperationBtn.addEventListener('click', () => {
    withButtonLoader(els.newOperationBtn, async () => {
      try {
        const data = await apiRequest(ROUTES.draftFinalize, 'POST', {
          operation_number: Math.max(parseInt(els.operationNumber.value, 10) || 1, 1),
          customer_name: els.customerName.value.trim() || null,
          model_code: els.modelCode.value.trim() || null,
        });
        applyState(data, true);
      } catch (e) {}
    }, 'جاري الحفظ...');
  });

  els.clearOperationsBtn.addEventListener('click', () => {
    withButtonLoader(els.clearOperationsBtn, async () => {
      try {
        const data = await apiRequest(ROUTES.invoicesClear, 'DELETE');
        openInvoiceIds.clear();
        applyState(data, false);
      } catch (e) {}
    }, 'جاري المسح...');
  });

  els.savedOperationsBody.addEventListener('click', (e) => {
    const sendBtn = e.target.closest('.send-to-print-btn');
    if (sendBtn) {
      const invoiceId = parseInt(sendBtn.dataset.invoiceId, 10);
      openInvoiceIds.delete(invoiceId);
      withButtonLoader(sendBtn, async () => {
        try {
          const data = await apiRequest(`${ROUTES.invoicesDeleteBase}/${invoiceId}/send-to-print`, 'POST');
          applyState(data, false);
        } catch (err) {}
      }, 'جاري الإرسال...');
      return;
    }

    const itemDeleteBtn = e.target.closest('.remove-op-item-btn');
    if (itemDeleteBtn) {
      const invoiceId = parseInt(itemDeleteBtn.dataset.invoiceId, 10);
      const itemId = itemDeleteBtn.dataset.itemId;
      openInvoiceIds.add(invoiceId);
      withButtonLoader(itemDeleteBtn, async () => {
        try {
          const data = await apiRequest(`${ROUTES.draftItemsDeleteBase}/${itemId}`, 'DELETE');
          applyState(data, false);
        } catch (err) {}
      });
      return;
    }

    const deleteOpBtn = e.target.closest('.remove-op-btn');
    if (deleteOpBtn) {
      const invoiceId = parseInt(deleteOpBtn.dataset.invoiceId, 10);
      openInvoiceIds.delete(invoiceId);
      withButtonLoader(deleteOpBtn, async () => {
        try {
          const data = await apiRequest(`${ROUTES.invoicesDeleteBase}/${invoiceId}`, 'DELETE');
          applyState(data, false);
        } catch (err) {}
      });
      return;
    }

    const summaryRow = e.target.closest('.op-summary-row');
    if (!summaryRow) return;
    const invoiceId = parseInt(summaryRow.dataset.invoiceId, 10);
    const detailRow = els.savedOperationsBody.querySelector(`.op-details-row[data-invoice-id="${invoiceId}"]`);
    const chevron = summaryRow.querySelector('.op-chevron');
    if (detailRow) {
      const isHidden = detailRow.classList.toggle('d-none');
      if (isHidden) {
        openInvoiceIds.delete(invoiceId);
      } else {
        openInvoiceIds.add(invoiceId);
      }
      if (chevron) chevron.textContent = isHidden ? '▸' : '▾';
    }
  });

  renderPrintTypeSelect();
  applyState(state, true);
  compute();
});
