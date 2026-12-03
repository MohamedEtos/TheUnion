document.addEventListener('DOMContentLoaded', function () {
  const cfg = window.PrintAdminConfig;
  if (!cfg) return;

  let orders = cfg.initialOrders || [];
  let currentPage = 1;
  let perPage = 5;
  const collapsedOrderIds = new Set();
  const expandedCompletedOrderIds = new Set();

  const els = {
    totalOrders: document.getElementById('adminTotalOrders'),
    activeOrders: document.getElementById('adminActiveOrders'),
    completedOrders: document.getElementById('adminCompletedOrders'),
    totalQuantity: document.getElementById('adminTotalQuantity'),
    doneQty: document.getElementById('adminDoneQty'),
    pendingQty: document.getElementById('adminPendingQty'),
    searchInput: document.getElementById('adminSearchInput'),
    statusFilter: document.getElementById('adminStatusFilter'),
    perPageSelect: document.getElementById('adminPerPageSelect'),
    refreshBtn: document.getElementById('adminRefreshBtn'),
    ordersContainer: document.getElementById('adminOrdersContainer'),
    emptyOrdersCard: document.getElementById('adminEmptyOrdersCard'),
    paginationWrapper: document.getElementById('adminPaginationWrapper'),
    paginationInfo: document.getElementById('adminPaginationInfo'),
    paginationList: document.getElementById('adminPaginationList'),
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

  function getDepartmentLabel(printType) {
    const normalized = String(printType || '').trim().toLowerCase();
    if (normalized === 'dtf') {
      return '<span class="badge badge-light-primary">قسم DTF</span>';
    }
    if (normalized === 'سبليميشن' || normalized === 'sublimation') {
      return '<span class="badge badge-light-info">سبليميشن</span>';
    }
    return '<span class="badge badge-light-warning">قسم الليزر</span>';
  }

  function isItemCompletelyDone(item) {
    return item.status === 'completed' && (Number(item.press_cost) <= 0 || item.press_status === 'completed');
  }

  function isOrderCompletelyDone(order) {
    const items = Array.isArray(order.items) ? order.items : [];
    return items.length > 0 && items.every(isItemCompletelyDone);
  }

  function getOrderStatusBadge(order, isFullyDone) {
    if (isFullyDone) {
      return '<span class="badge rounded-pill badge-light-primary">مكتمل بالكامل</span>';
    }
    const items = Array.isArray(order.items) ? order.items : [];
    const hasActivity =
      order.status === 'printing' ||
      items.some((i) => i.status !== 'pending' || (Number(i.press_cost) > 0 && i.press_status !== 'pending'));
    if (hasActivity) {
      return '<span class="badge rounded-pill badge-light-info">قيد التشغيل</span>';
    }
    return '<span class="badge rounded-pill badge-light-warning">قيد الانتظار</span>';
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

  function updateSummary() {
    const totalOrdersCount = orders.length;
    const completedCount = orders.filter(isOrderCompletelyDone).length;
    const activeCount = totalOrdersCount - completedCount;

    let totalQty = 0;
    let doneQty = 0;
    let pendingQty = 0;

    orders.forEach((order) => {
      const items = Array.isArray(order.items) ? order.items : [];
      items.forEach((item) => {
        const qty = Number(item.quantity) || 0;
        totalQty += qty;
        if (isItemCompletelyDone(item)) {
          doneQty += qty;
        } else {
          pendingQty += qty;
        }
      });
    });

    els.totalOrders.textContent = totalOrdersCount;
    els.activeOrders.textContent = activeCount;
    els.completedOrders.textContent = completedCount;
    els.totalQuantity.textContent = totalQty;
    els.doneQty.textContent = doneQty;
    els.pendingQty.textContent = pendingQty;
  }

  function getFilteredOrders() {
    const query = (els.searchInput.value || '').trim().toLowerCase();
    const statusFilter = els.statusFilter.value;

    return orders
      .filter((order) => {
        const orderDone = isOrderCompletelyDone(order);
        if (statusFilter === 'active' && orderDone) return false;
        if (statusFilter === 'completed' && !orderDone) return false;
        if (statusFilter !== 'all' && statusFilter !== 'active' && statusFilter !== 'completed' && order.status !== statusFilter) return false;

        if (!query) return true;
        const opNum = String(order.operation_number || '').toLowerCase();
        const customer = String(order.customer?.name || '').toLowerCase();
        const modelCode = String(order.model_code || '').toLowerCase();
        return opNum.includes(query) || customer.includes(query) || modelCode.includes(query);
      })
      .sort((a, b) => (Number(b.operation_number) || 0) - (Number(a.operation_number) || 0));
  }

  function renderPagination(totalItems, totalPages, startIdx, endIdx) {
    if (!els.paginationWrapper || !els.paginationList || !els.paginationInfo) return;

    if (totalItems === 0) {
      els.paginationWrapper.classList.add('d-none');
      els.paginationList.innerHTML = '';
      els.paginationInfo.textContent = '';
      return;
    }

    els.paginationWrapper.classList.remove('d-none');
    els.paginationInfo.textContent = `عرض ${startIdx + 1} - ${endIdx} من أصل ${totalItems} أوردر`;

    if (totalPages <= 1) {
      els.paginationList.innerHTML = '';
      return;
    }

    const pages = [];
    pages.push(`
      <li class="page-item ${currentPage <= 1 ? 'disabled' : ''}">
        <a class="page-link" href="#" data-page="${currentPage - 1}">السابق</a>
      </li>
    `);

    for (let p = 1; p <= totalPages; p++) {
      if (p === 1 || p === totalPages || Math.abs(p - currentPage) <= 1) {
        pages.push(`
          <li class="page-item ${p === currentPage ? 'active' : ''}">
            <a class="page-link" href="#" data-page="${p}">${p}</a>
          </li>
        `);
      } else if (Math.abs(p - currentPage) === 2) {
        pages.push('<li class="page-item disabled"><span class="page-link">...</span></li>');
      }
    }

    pages.push(`
      <li class="page-item ${currentPage >= totalPages ? 'disabled' : ''}">
        <a class="page-link" href="#" data-page="${currentPage + 1}">التالي</a>
      </li>
    `);

    els.paginationList.innerHTML = pages.join('');
  }

  function renderOrders() {
    updateSummary();
    const filtered = getFilteredOrders();
    const totalItems = filtered.length;

    if (totalItems === 0) {
      els.ordersContainer.innerHTML = '';
      els.ordersContainer.appendChild(els.emptyOrdersCard);
      els.emptyOrdersCard.classList.remove('d-none');
      renderPagination(0, 0, 0, 0);
      return;
    }

    const pageSize = perPage === 'all' ? totalItems : perPage;
    const totalPages = Math.max(1, Math.ceil(totalItems / pageSize));
    if (currentPage > totalPages) currentPage = totalPages;

    const startIdx = (currentPage - 1) * pageSize;
    const endIdx = Math.min(startIdx + pageSize, totalItems);
    const paginatedOrders = filtered.slice(startIdx, endIdx);

    els.emptyOrdersCard.classList.add('d-none');
    els.ordersContainer.innerHTML = '';

    paginatedOrders.forEach((order) => {
      const items = Array.isArray(order.items) ? order.items : [];
      const customerName = order.customer ? order.customer.name : '-';
      const orderFullyDone = isOrderCompletelyDone(order);
      const isCollapsed = orderFullyDone
        ? !expandedCompletedOrderIds.has(order.id)
        : collapsedOrderIds.has(order.id);

      const completedItems = items.filter(isItemCompletelyDone);
      const printingItems = items.filter((i) => !isItemCompletelyDone(i) && (i.status === 'printing' || (Number(i.press_cost) > 0 && i.press_status === 'pressing') || (i.status === 'completed' && Number(i.press_cost) > 0 && i.press_status !== 'completed')));
      const waitingItems = items.filter((i) => !isItemCompletelyDone(i) && !printingItems.includes(i));

      const totalOrderQty = items.reduce((sum, i) => sum + (Number(i.quantity) || 0), 0);
      const completedOrderQty = completedItems.reduce((sum, i) => sum + (Number(i.quantity) || 0), 0);
      const printingOrderQty = printingItems.reduce((sum, i) => sum + (Number(i.quantity) || 0), 0);
      const waitingOrderQty = waitingItems.reduce((sum, i) => sum + (Number(i.quantity) || 0), 0);

      let totalSteps = 0;
      let doneSteps = 0;
      items.forEach((i) => {
        const hasPress = Number(i.press_cost) > 0;
        totalSteps += hasPress ? 2 : 1;
        if (i.status === 'completed') doneSteps += 1;
        if (hasPress && i.press_status === 'completed') doneSteps += 1;
      });
      const progressPercent = totalSteps > 0 ? Math.round((doneSteps / totalSteps) * 100) : 0;

      const startDateValue = order.queued_at || order.started_at || order.created_at;

      const rowsHtml = items
        .map((item, idx) => {
          const hasPress = Number(item.press_cost) > 0;
          const isPrintDone = item.status === 'completed';
          const isPrintingItem = item.status === 'printing';
          const isPressDone = !hasPress || item.press_status === 'completed';
          const isFullyDone = isPrintDone && isPressDone;

          const imageCell = item.image_url
            ? `<img src="${escapeHtml(item.image_url)}" alt="صورة" class="print-thumb" style="width:40px;height:40px;object-fit:cover;border-radius:4px;cursor:pointer;" data-full-url="${escapeHtml(item.image_url)}" data-title="عملية #${escapeHtml(order.operation_number)} - ${escapeHtml(item.print_type)}" />`
            : '<span class="text-muted small">لا توجد</span>';

          const pressCell = hasPress
            ? '<span class="badge badge-light-primary">نعم</span>'
            : '<span class="badge badge-light-secondary">لا</span>';

          let itemStatusBadge = '<span class="badge badge-light-secondary">قيد الانتظار (لم يبدأ)</span>';
          if (isPrintDone) {
            itemStatusBadge = '<span class="badge badge-light-primary">✓ تمت الطباعة</span>';
          } else if (isPrintingItem) {
            itemStatusBadge = '<span class="badge badge-light-info">⏳ جاري الطباعة</span>';
          }

          let pressStatusBadge = '<span class="text-muted small">بدون كبس</span>';
          if (hasPress) {
            if (item.press_status === 'completed') {
              pressStatusBadge = '<span class="badge badge-light-primary">✓ تم الكبس</span>';
            } else if (item.press_status === 'pressing') {
              pressStatusBadge = '<span class="badge badge-light-info">⏳ جاري الكبس</span>';
            } else {
              pressStatusBadge = '<span class="badge badge-light-warning">لم يُكبس بعد</span>';
            }
          }

          return `
            <tr class="${isFullyDone ? 'admin-item-done' : ''}">
              <td>${idx + 1}</td>
              <td>${imageCell}</td>
              <td>
                <span class="fw-bolder">${escapeHtml(item.print_type)}</span>
                <div class="mt-25">${getDepartmentLabel(item.print_type)}</div>
                ${item.notes ? `<div class="small text-muted mt-25"><strong>ملاحظة:</strong> ${escapeHtml(item.notes)}</div>` : ''}
              </td>
              <td>${fmt(item.length, 1)} × ${fmt(item.width, 1)} سم</td>
              <td class="fw-bolder text-primary fs-6">${item.quantity}</td>
              <td>${pressCell}</td>
              <td>${itemStatusBadge}</td>
              <td>${pressStatusBadge}</td>
            </tr>
          `;
        })
        .join('');

      const cardClass = orderFullyDone
        ? 'border-primary'
        : completedItems.length > 0 || doneSteps > 0
          ? 'border-warning'
          : '';

      const card = document.createElement('div');
      card.className = `card mb-2 ${cardClass}`;
      card.innerHTML = `
        <div class="card-header border-bottom d-flex flex-wrap justify-content-between align-items-center gap-1">
          <div class="d-flex flex-wrap align-items-center gap-1">
            <h4 class="card-title mb-0">عملية #${escapeHtml(order.operation_number)}</h4>
            ${getOrderStatusBadge(order, orderFullyDone)}
            <span class="text-muted">| العميل: <strong>${escapeHtml(customerName)}</strong></span>
            ${order.model_code ? `<span class="text-muted">| الموديل: <strong>${escapeHtml(order.model_code)}</strong></span>` : ''}
            <span class="text-muted">| تاريخ التشغيل: <strong>${escapeHtml(formatDateTime(startDateValue))}</strong></span>
          </div>
          <div class="d-flex flex-wrap align-items-center gap-75">
            <span class="badge badge-light-primary">إجمالي الكمية: ${totalOrderQty}</span>
            <span class="badge badge-light-primary">منتهي: ${completedItems.length} بند (${completedOrderQty} قطعة)</span>
            ${printingItems.length > 0 ? `<span class="badge badge-light-info">جاري: ${printingItems.length} بند (${printingOrderQty} قطعة)</span>` : ''}
            ${waitingItems.length > 0 ? `<span class="badge badge-light-secondary">لم يبدأ: ${waitingItems.length} بند (${waitingOrderQty} قطعة)</span>` : ''}
            <button type="button" class="btn btn-sm btn-outline-secondary toggle-order-details-btn" data-order-id="${order.id}">
              ${isCollapsed ? 'عرض التفاصيل' : 'إخفاء التفاصيل'}
            </button>
          </div>
        </div>
        <div class="px-2 pt-1 pb-50">
          <div class="d-flex justify-content-between small text-muted mb-25">
            <span>نسبة الإنجاز (${completedItems.length} / ${items.length} بنود)</span>
            <span>${progressPercent}%</span>
          </div>
          <div class="progress progress-bar-primary" style="height: 8px;">
            <div class="progress-bar" role="progressbar" style="width: ${progressPercent}%;" aria-valuenow="${progressPercent}" aria-valuemin="0" aria-valuemax="100"></div>
          </div>
        </div>
        <div class="table-responsive ${isCollapsed ? 'd-none' : ''}">
          <table class="table table-hover mb-0">
            <thead>
              <tr>
                <th>#</th>
                <th>الصورة</th>
                <th>نوع الطباعة / القسم</th>
                <th>المقاس</th>
                <th>الكمية</th>
                <th>الكبس</th>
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

  els.searchInput.addEventListener('input', () => {
    currentPage = 1;
    renderOrders();
  });

  els.statusFilter.addEventListener('change', () => {
    currentPage = 1;
    renderOrders();
  });

  if (els.perPageSelect) {
    els.perPageSelect.addEventListener('change', () => {
      const val = els.perPageSelect.value;
      perPage = val === 'all' ? 'all' : Math.max(1, parseInt(val, 10) || 5);
      currentPage = 1;
      renderOrders();
    });
  }

  if (els.paginationList) {
    els.paginationList.addEventListener('click', (e) => {
      const link = e.target.closest('a.page-link[data-page]');
      if (!link) return;
      e.preventDefault();
      const targetPage = parseInt(link.dataset.page, 10);
      if (!Number.isInteger(targetPage) || targetPage < 1) return;
      currentPage = targetPage;
      renderOrders();
      window.scrollTo({ top: 0, behavior: 'smooth' });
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

  let isRefreshing = false;

  async function refreshOrders(silent = false) {
    if (isRefreshing) return;
    if (silent && document.hidden) return;

    isRefreshing = true;
    const run = async () => {
      try {
        const res = await fetch(cfg.routes.ordersList, {
          headers: { Accept: 'application/json' },
        });
        if (!res.ok) return;
        const data = await res.json();
        orders = data.orders || [];
        renderOrders();
      } catch (err) {}
    };

    try {
      if (silent) {
        await run();
      } else {
        await withButtonLoader(els.refreshBtn, run, 'جاري التحديث...');
      }
    } finally {
      isRefreshing = false;
    }
  }

  els.refreshBtn.addEventListener('click', () => refreshOrders(false));
  setInterval(() => refreshOrders(true), 3000);

  els.ordersContainer.addEventListener('click', (e) => {
    const thumb = e.target.closest('.print-thumb');
    if (thumb) {
      openImageModal(thumb.dataset.fullUrl, thumb.dataset.title);
      return;
    }

    const toggleBtn = e.target.closest('.toggle-order-details-btn');
    if (toggleBtn) {
      const orderId = parseInt(toggleBtn.dataset.orderId, 10);
      const targetOrder = orders.find((o) => o.id === orderId);
      if (targetOrder && isOrderCompletelyDone(targetOrder)) {
        if (expandedCompletedOrderIds.has(orderId)) {
          expandedCompletedOrderIds.delete(orderId);
        } else {
          expandedCompletedOrderIds.add(orderId);
        }
      } else if (collapsedOrderIds.has(orderId)) {
        collapsedOrderIds.delete(orderId);
      } else {
        collapsedOrderIds.add(orderId);
      }
      renderOrders();
    }
  });

  renderOrders();
});
