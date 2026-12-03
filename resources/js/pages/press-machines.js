document.addEventListener('DOMContentLoaded', function () {
  const cfg = window.PressMachinesConfig;
  if (!cfg) return;

  const CSRF_TOKEN = cfg.csrfToken || '';
  const ROUTES = cfg.routes;
  let orders = cfg.initialOrders || [];

  const els = {
    ordersContainer: document.getElementById('machineOrdersContainer'),
    emptyOrdersCard: document.getElementById('emptyOrdersCard'),
    queueCountBadge: document.getElementById('queueCountBadge'),
    pressingCountBadge: document.getElementById('pressingCountBadge'),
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

  function formatDateTime(value) {
    if (!value) return '-';
    const date = new Date(value);
    if (Number.isNaN(date.getTime())) return '-';
    return date.toLocaleString('en-GB', {
      year: 'numeric',
      month: '2-digit',
      day: '2-digit',
      hour: '2-digit',
      minute: '2-digit',
    });
  }

  async function withButtonLoader(btn, asyncFn, loadingText = null) {
    if (!btn || btn.disabled) return;
    const originalHtml = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = !loadingText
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
    const pressingCount = orders.filter((o) => (o.items || []).some((i) => i.press_status === 'pressing')).length;
    const queueCount = orders.length - pressingCount;
    els.queueCountBadge.textContent = `قيد الانتظار: ${queueCount}`;
    els.pressingCountBadge.textContent = `جاري الكبس: ${pressingCount}`;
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
      const isPressing = items.some((i) => i.press_status === 'pressing');
      const allPrintCompleted = items.length > 0 && items.every((i) => i.status === 'completed');
      const completedCount = items.filter((i) => i.press_status === 'completed').length;
      const allCompleted = items.length > 0 && completedCount === items.length;
      const hasStartedOrPartial = isPressing || completedCount > 0;

      let borderClass = '';
      if (allCompleted) {
        borderClass = 'is-all-completed';
      } else if (hasStartedOrPartial) {
        borderClass = 'is-partial';
      }

      const statusBadge = isPressing
        ? '<span class="badge rounded-pill badge-light-info">جاري الكبس</span>'
        : '<span class="badge rounded-pill badge-light-warning">قيد الانتظار</span>';

      const rowsHtml = items
        .map((item, idx) => {
          const isCompleted = item.press_status === 'completed';

          const imageCell = item.image_url
            ? `<img src="${escapeHtml(item.image_url)}" alt="صورة" class="print-thumb" data-full-url="${escapeHtml(item.image_url)}" data-title="عملية #${escapeHtml(order.operation_number)} - ${escapeHtml(item.print_type)}" />`
            : '<span class="text-muted small">لا توجد</span>';

          let printStatusBadge = '<span class="badge badge-light-secondary">لم تُطبع بعد</span>';
          if (item.status === 'completed') {
            printStatusBadge = '<span class="badge badge-light-primary">✓ تمت الطباعة</span>';
          } else if (item.status === 'printing') {
            printStatusBadge = '<span class="badge badge-light-info">جاري الطباعة</span>';
          }

          const isPrintCompleted = item.status === 'completed';
          const pressBtn = isCompleted
            ? `<button type="button" class="btn btn-sm btn-success toggle-press-status-btn" data-order-id="${order.id}" data-item-id="${item.id}">✓ تم الكبس</button>`
            : `<button type="button" class="btn btn-sm btn-outline-success toggle-press-status-btn" data-order-id="${order.id}" data-item-id="${item.id}" ${isPrintCompleted ? '' : 'disabled title="يجب انتهاء الطباعة أولاً"'}>انتهى الكبس</button>`;

          return `
            <tr class="${isCompleted ? 'item-completed' : ''}">
              <td>${idx + 1}</td>
              <td>${imageCell}</td>
              <td>
                <span class="badge badge-light-primary">${escapeHtml(item.print_type)}</span>
                ${item.notes ? `<div class="small text-muted mt-25"><strong>ملاحظة:</strong> ${escapeHtml(item.notes)}</div>` : ''}
              </td>
              <td class="fw-bolder">${fmt(item.length, 1)} × ${fmt(item.width, 1)} سم</td>
              <td>
                <input
                  type="number"
                  min="1"
                  step="1"
                  class="form-control form-control-sm fw-bolder text-primary item-quantity-input"
                  style="width: 85px;"
                  data-item-id="${item.id}"
                  data-original-qty="${item.quantity}"
                  value="${item.quantity}"
                />
              </td>
              <td>${printStatusBadge}</td>
              <td>${pressBtn}</td>
            </tr>
          `;
        })
        .join('');

      const startDateValue = order.queued_at || order.started_at || order.created_at;

      const card = document.createElement('div');
      card.className = `card machine-order-card mb-2 ${borderClass}`;
      card.dataset.orderId = order.id;
      card.innerHTML = `
        <div class="card-header border-bottom d-flex flex-wrap justify-content-between align-items-center gap-1">
          <div class="d-flex flex-wrap align-items-center gap-1">
            <h4 class="card-title mb-0">عملية #${escapeHtml(order.operation_number)}</h4>
            ${statusBadge}
            <span class="text-muted">| العميل: <strong>${escapeHtml(customerName)}</strong></span>
            ${order.model_code ? `<span class="text-muted">| الموديل: <strong>${escapeHtml(order.model_code)}</strong></span>` : ''}
            <span class="text-muted">| تاريخ التشغيل: <strong>${escapeHtml(formatDateTime(startDateValue))}</strong></span>
            <span class="badge badge-light-info">${completedCount} / ${items.length} مكبوس</span>
          </div>
          <div class="d-flex flex-wrap align-items-center gap-50">
            ${!isPressing ? `
              <button
                type="button"
                class="btn btn-sm btn-primary start-pressing-btn"
                data-order-id="${order.id}"
                ${allPrintCompleted ? '' : 'disabled title="يجب انتهاء مراحل الطباعة أولاً"'}
              >
                بدء الكبس
              </button>
            ` : ''}
          </div>
        </div>
        <div class="table-responsive">
          <table class="table table-hover mb-0">
            <thead>
              <tr>
                <th>#</th>
                <th>الصورة</th>
                <th>نوع الطباعة</th>
                <th>المقاس (طول × عرض)</th>
                <th>الكمية</th>
                <th>حالة الطباعة</th>
                <th>حالة الكبس</th>
              </tr>
            </thead>
            <tbody>${rowsHtml}</tbody>
          </table>
        </div>
      `;

      els.ordersContainer.appendChild(card);
    });
  }

  let isRefreshing = false;

  async function refreshOrders(silent = false) {
    if (isRefreshing) return;
    if (silent && document.hidden) return;
    if (silent && document.activeElement && document.activeElement.classList.contains('item-quantity-input')) {
      return;
    }

    isRefreshing = true;
    const run = async () => {
      try {
        const data = await apiRequest(ROUTES.ordersList);
        orders = data.orders || [];
        renderOrders();
      } catch (e) {}
    };

    try {
      if (silent) {
        await run();
      } else {
        await withButtonLoader(els.refreshOrdersBtn, run, 'جاري التحديث...');
      }
    } finally {
      isRefreshing = false;
    }
  }

  els.refreshOrdersBtn.addEventListener('click', () => refreshOrders(false));
  setInterval(() => refreshOrders(true), 3000);

  els.ordersContainer.addEventListener('click', (e) => {
    const thumb = e.target.closest('.print-thumb');
    if (thumb) {
      openImageModal(thumb.dataset.fullUrl, thumb.dataset.title);
      return;
    }

    const togglePressStatusBtn = e.target.closest('.toggle-press-status-btn');
    if (togglePressStatusBtn) {
      const itemId = parseInt(togglePressStatusBtn.dataset.itemId, 10);
      const orderId = parseInt(togglePressStatusBtn.dataset.orderId, 10);

      withButtonLoader(togglePressStatusBtn, async () => {
        try {
          const data = await apiRequest(`${ROUTES.itemsBase}/${itemId}/toggle-press-status`, 'POST');
          const serverOrders = data.orders || [];
          const stillInServer = serverOrders.some((o) => o.id === orderId);

          if (!stillInServer) {
            const localOrder = orders.find((o) => o.id === orderId);
            if (localOrder && Array.isArray(localOrder.items)) {
              localOrder.items.forEach((it) => {
                if (it.id === itemId) it.press_status = 'completed';
              });
            }
            renderOrders();
            const cardEl = els.ordersContainer.querySelector(`.machine-order-card[data-order-id="${orderId}"]`);
            if (cardEl) {
              setTimeout(() => {
                cardEl.style.opacity = '0';
                setTimeout(() => {
                  orders = serverOrders;
                  renderOrders();
                }, 350);
              }, 900);
              return;
            }
          }

          orders = serverOrders;
          renderOrders();
        } catch (err) {}
      }, 'جاري الحفظ...');
      return;
    }

    const startBtn = e.target.closest('.start-pressing-btn');
    if (startBtn) {
      const orderId = startBtn.dataset.orderId;
      withButtonLoader(startBtn, async () => {
        try {
          const data = await apiRequest(`${ROUTES.ordersBase}/${orderId}/start`, 'POST');
          orders = data.orders || [];
          renderOrders();
        } catch (err) {}
      }, 'جاري البدء...');
    }
  });

  els.ordersContainer.addEventListener('change', async (e) => {
    const qtyInput = e.target.closest('.item-quantity-input');
    if (!qtyInput) return;

    const itemId = parseInt(qtyInput.dataset.itemId, 10);
    const originalQty = parseInt(qtyInput.dataset.originalQty, 10);
    const nextQty = parseInt(qtyInput.value, 10);

    if (!Number.isInteger(nextQty) || nextQty < 1) {
      qtyInput.value = originalQty;
      return;
    }

    if (nextQty === originalQty) return;

    qtyInput.disabled = true;
    try {
      const data = await apiRequest(`${ROUTES.itemsBase}/${itemId}/quantity`, 'PATCH', {
        quantity: nextQty,
      });
      orders = data.orders || [];
      renderOrders();
    } catch (err) {
      qtyInput.value = originalQty;
      qtyInput.disabled = false;
    }
  });

  els.ordersContainer.addEventListener('keydown', (e) => {
    if (e.key === 'Enter' && e.target.classList.contains('item-quantity-input')) {
      e.preventDefault();
      e.target.blur();
    }
  });

  renderOrders();
});
