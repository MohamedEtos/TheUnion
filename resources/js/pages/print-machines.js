document.addEventListener('DOMContentLoaded', function () {
  const cfg = window.PrintMachinesConfig;
  if (!cfg) return;

  const CSRF_TOKEN = cfg.csrfToken || '';
  const ROUTES = cfg.routes;
  let orders = cfg.initialOrders || [];

  const els = {
    ordersContainer: document.getElementById('machineOrdersContainer'),
    emptyOrdersCard: document.getElementById('emptyOrdersCard'),
    queueCountBadge: document.getElementById('queueCountBadge'),
    printingCountBadge: document.getElementById('printingCountBadge'),
    refreshOrdersBtn: document.getElementById('refreshOrdersBtn'),
    imageModalEl: document.getElementById('imagePreviewModal'),
    modalPreviewImg: document.getElementById('modalPreviewImg'),
    imagePreviewTitle: document.getElementById('imagePreviewTitle'),
  };

  function escapeHtml(str) {
    return String(str)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;');
  }

  function fmt(value, decimals = 1) {
    return Number(value).toLocaleString('en-US', {
      minimumFractionDigits: decimals,
      maximumFractionDigits: decimals,
    });
  }

  async function apiRequest(url, method = 'GET', body = null) {
    const options = {
      method,
      headers: {
        Accept: 'application/json',
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': CSRF_TOKEN,
      },
    };
    if (body !== null) {
      options.body = JSON.stringify(body);
    }
    const res = await fetch(url, options);
    const data = await res.json().catch(() => ({}));
    if (!res.ok) {
      throw new Error(data?.message || 'Request failed');
    }
    return data;
  }

  function updateCounters() {
    const queueCount = orders.filter((o) => o.status === 'in_queue').length;
    const printingCount = orders.filter((o) => o.status === 'printing').length;
    els.queueCountBadge.textContent = `قيد الانتظار: ${queueCount}`;
    els.printingCountBadge.textContent = `قيد التشغيل: ${printingCount}`;
  }

  function openImageModal(url, title) {
    if (!url || !els.imageModalEl) return;
    els.modalPreviewImg.src = url;
    els.imagePreviewTitle.textContent = title || 'صورة الطباعة';
    if (window.bootstrap && window.bootstrap.Modal) {
      window.bootstrap.Modal.getOrCreateInstance(els.imageModalEl).show();
    } else if (window.jQuery) {
      window.jQuery(els.imageModalEl).modal('show');
    }
  }

  function renderOrders() {
    updateCounters();

    if (orders.length === 0) {
      els.ordersContainer.innerHTML = '';
      els.ordersContainer.appendChild(els.emptyOrdersCard);
      els.emptyOrdersCard.classList.remove('d-none');
      return;
    }

    els.emptyOrdersCard.classList.add('d-none');
    els.ordersContainer.innerHTML = '';

    orders.forEach((order) => {
      const items = Array.isArray(order.items) ? order.items : [];
      const customerName = order.customer ? order.customer.name : '-';
      const isPrinting = order.status === 'printing';
      const confirmedCount = items.filter((i) => i.is_confirmed).length;
      const completedCount = items.filter((i) => i.status === 'completed').length;
      const allConfirmed = items.length > 0 && confirmedCount === items.length;

      const statusBadge = isPrinting
        ? '<span class="badge rounded-pill badge-light-success">قيد التشغيل على الماكينة</span>'
        : '<span class="badge rounded-pill badge-light-warning">قيد الانتظار</span>';

      const rowsHtml = items
        .map((item, idx) => {
          const isCompleted = item.status === 'completed';
          const rowClasses = [
            isCompleted ? 'item-completed' : '',
            !isCompleted && item.is_confirmed ? 'item-confirmed' : '',
          ]
            .filter(Boolean)
            .join(' ');

          const imageCell = item.image_url
            ? `<img src="${escapeHtml(item.image_url)}" alt="صورة" class="print-thumb" data-full-url="${escapeHtml(item.image_url)}" data-title="عملية #${escapeHtml(order.operation_number)} - ${escapeHtml(item.print_type)}" />`
            : '<span class="text-muted small">لا توجد</span>';

          const pressCell =
            item.press_cost > 0
              ? '<span class="badge badge-light-success">نعم</span>'
              : '<span class="badge badge-light-secondary">لا</span>';

          const statusBtn = isCompleted
            ? `<button type="button" class="btn btn-sm btn-success toggle-item-status-btn" data-item-id="${item.id}">✓ تمت الطباعة</button>`
            : `<button type="button" class="btn btn-sm btn-outline-success toggle-item-status-btn" data-item-id="${item.id}">انتهت الطباعة</button>`;

          return `
            <tr class="${rowClasses}">
              <td class="text-center">
                <input type="checkbox" class="form-check-input confirm-item-checkbox" data-item-id="${item.id}" ${item.is_confirmed ? 'checked' : ''} />
              </td>
              <td>${idx + 1}</td>
              <td>${imageCell}</td>
              <td><span class="badge badge-light-primary">${escapeHtml(item.print_type)}</span></td>
              <td>${fmt(item.paper_width, 0)} سم</td>
              <td class="fw-bolder">${fmt(item.length, 1)} × ${fmt(item.width, 1)} سم</td>
              <td>${fmt(item.piece_area, 1)} سم²</td>
              <td class="fw-bolder text-primary fs-6">${item.quantity}</td>
              <td>${pressCell}</td>
              <td>${statusBtn}</td>
            </tr>
          `;
        })
        .join('');

      const card = document.createElement('div');
      card.className = `card machine-order-card mb-2 ${isPrinting ? 'is-printing' : ''}`;
      card.innerHTML = `
        <div class="card-header border-bottom d-flex flex-wrap justify-content-between align-items-center gap-1">
          <div class="d-flex flex-wrap align-items-center gap-1">
            <h4 class="card-title mb-0">عملية #${escapeHtml(order.operation_number)}</h4>
            ${statusBadge}
            <span class="text-muted">| العميل: <strong>${escapeHtml(customerName)}</strong></span>
            ${order.model_code ? `<span class="text-muted">| الموديل: <strong>${escapeHtml(order.model_code)}</strong></span>` : ''}
            <span class="badge badge-light-secondary">${confirmedCount} / ${items.length} مؤكد</span>
            <span class="badge badge-light-info">${completedCount} / ${items.length} مطبوع</span>
          </div>
          <div class="d-flex flex-wrap align-items-center gap-50">
            ${!allConfirmed ? `
              <button type="button" class="btn btn-sm btn-outline-primary confirm-all-btn" data-order-id="${order.id}">
                تأكيد الكل
              </button>
            ` : ''}
            ${!isPrinting ? `
              <button type="button" class="btn btn-sm btn-primary start-printing-btn" data-order-id="${order.id}">
                بدء تشغيل
              </button>
            ` : ''}
          </div>
        </div>
        <div class="table-responsive">
          <table class="table table-hover mb-0">
            <thead>
              <tr>
                <th class="text-center">تأكيد</th>
                <th>#</th>
                <th>الصورة</th>
                <th>نوع الطباعة</th>
                <th>عرض الورق</th>
                <th>المقاس (طول × عرض)</th>
                <th>المساحة</th>
                <th>الكمية</th>
                <th>الكبس</th>
                <th>حالة الطباعة</th>
              </tr>
            </thead>
            <tbody>${rowsHtml}</tbody>
          </table>
        </div>
      `;

      els.ordersContainer.appendChild(card);
    });
  }

  els.refreshOrdersBtn.addEventListener('click', async () => {
    try {
      const data = await apiRequest(ROUTES.ordersList);
      orders = data.orders || [];
      renderOrders();
    } catch (e) {}
  });

  els.ordersContainer.addEventListener('change', async (e) => {
    const checkbox = e.target.closest('.confirm-item-checkbox');
    if (!checkbox) return;
    const itemId = checkbox.dataset.itemId;
    try {
      const data = await apiRequest(`${ROUTES.itemsBase}/${itemId}/toggle-confirm`, 'POST');
      orders = data.orders || [];
      renderOrders();
    } catch (err) {}
  });

  els.ordersContainer.addEventListener('click', async (e) => {
    const thumb = e.target.closest('.print-thumb');
    if (thumb) {
      openImageModal(thumb.dataset.fullUrl, thumb.dataset.title);
      return;
    }

    const toggleStatusBtn = e.target.closest('.toggle-item-status-btn');
    if (toggleStatusBtn) {
      const itemId = toggleStatusBtn.dataset.itemId;
      try {
        const data = await apiRequest(`${ROUTES.itemsBase}/${itemId}/toggle-status`, 'POST');
        orders = data.orders || [];
        renderOrders();
      } catch (err) {}
      return;
    }

    const confirmAllBtn = e.target.closest('.confirm-all-btn');
    if (confirmAllBtn) {
      const orderId = confirmAllBtn.dataset.orderId;
      try {
        const data = await apiRequest(`${ROUTES.ordersBase}/${orderId}/confirm-all`, 'POST');
        orders = data.orders || [];
        renderOrders();
      } catch (err) {}
      return;
    }

    const startBtn = e.target.closest('.start-printing-btn');
    if (startBtn) {
      const orderId = startBtn.dataset.orderId;
      try {
        const data = await apiRequest(`${ROUTES.ordersBase}/${orderId}/start`, 'POST');
        orders = data.orders || [];
        renderOrders();
      } catch (err) {}
    }
  });

  renderOrders();
});
