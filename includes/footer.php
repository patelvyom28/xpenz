<?php
/**
 * XPenz Global Footer & Reusable Dark Confirmation Modal (#globalDeleteModal)
 * Supports Delete and Logout actions on all root, module, and admin pages.
 */
if (empty($GLOBALS['xpenz_confirm_modal_rendered'])):
    $GLOBALS['xpenz_confirm_modal_rendered'] = true;
    $current_dir = basename(dirname($_SERVER['PHP_SELF'] ?? ''));
    $in_subdir = in_array($current_dir, ['modules', 'admin', 'auth'], true);
    $confirm_asset_prefix = isset($is_root)
        ? ($is_root ? '' : '../')
        : ($in_subdir ? '../' : '');
?>
<!-- Global Reusable Dark Confirmation Modal (Delete & Logout) -->
<div class="modal fade" id="globalDeleteModal" tabindex="-1" aria-labelledby="deleteModalTitle" aria-hidden="true" style="z-index: 1065;">
    <div class="modal-dialog modal-dialog-centered" style="max-width: 460px;">
        <div class="modal-content text-white" style="background: linear-gradient(155deg, #111827 0%, #0f172a 100%); border-radius: 18px; border: 1px solid rgba(248, 81, 73, 0.35); box-shadow: 0 0 36px rgba(248, 81, 73, 0.18), 0 24px 60px rgba(0, 0, 0, 0.78); overflow: hidden;">
            <div class="modal-header border-bottom border-secondary border-opacity-25 px-4 py-3 d-flex align-items-center justify-content-between">
                <div class="d-flex align-items-center gap-3">
                    <span id="deleteModalIconBadge" class="rounded-circle d-inline-flex align-items-center justify-content-center flex-shrink-0" style="width: 40px; height: 40px; background: rgba(248, 81, 73, 0.16); border: 1px solid rgba(248, 81, 73, 0.4); color: #f85149;">
                        <i id="deleteModalIcon" class="fa-solid fa-trash-can"></i>
                    </span>
                    <h5 class="modal-title fw-bold text-white mb-0 fs-6" id="deleteModalTitle">Confirm Delete?</h5>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body px-4 py-3">
                <p id="deleteModalQuestion" class="fw-bold text-white mb-2">Are you sure you want to delete this item?</p>
                <p id="deleteModalDesc" class="text-subtle small mb-3">This record will be permanently removed.</p>
                <div id="deleteModalWarningBox" class="d-flex align-items-center gap-2 rounded-3 px-3 py-2 small" style="background: rgba(245, 158, 11, 0.1); border: 1px solid rgba(245, 158, 11, 0.3); color: #fbbf24;">
                    <span>⚠️ This action cannot be undone.</span>
                </div>
            </div>
            <div class="modal-footer border-top border-secondary border-opacity-25 px-4 py-3 d-flex justify-content-end gap-2">
                <button type="button" class="btn btn-outline-secondary btn-sm px-3" data-bs-dismiss="modal">Cancel</button>
                <button type="button" id="confirmDeleteBtn" class="btn btn-danger btn-sm px-3 fw-semibold">
                    <i class="fa-solid fa-trash me-1"></i> Yes, Delete
                </button>
            </div>
        </div>
    </div>
</div>
<script src="<?= htmlspecialchars($confirm_asset_prefix . 'assets/js/confirm_modal.js') ?>"></script>
<?php endif; ?>
