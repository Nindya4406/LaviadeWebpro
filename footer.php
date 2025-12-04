<!-- Footer -->
<footer class="sticky-footer bg-white">
    <div class="container my-auto">
        <div class="copyright text-center my-auto">
            <span>Copyright &copy; Cloth Studio <?= date('Y') ?></span>
        </div>
    </div>
</footer>
<!-- End of Footer -->

<!-- Scroll to Top Button-->
<a class="scroll-to-top rounded" href="#page-top">
    <i class="fas fa-angle-up"></i>
</a>

<!-- Logout Modal-->
<div class="modal fade" id="logoutModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Ready to Leave?</h5>
                <button class="close" type="button" data-dismiss="modal">
                    <span aria-hidden="true">×</span>
                </button>
            </div>
            <div class="modal-body">Select "Logout" below if you are ready to end your current session.</div>
            <div class="modal-footer">
                <button class="btn btn-secondary" type="button" data-dismiss="modal">Cancel</button>
                <a class="btn btn-primary" href="logout.php">Logout</a>
            </div>
        </div>
    </div>
</div>

<!-- JavaScript Libraries -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="../js/sb-admin-2.min.js"></script>

<!-- Page Level Plugins -->
<script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.11.5/js/dataTables.bootstrap4.min.js"></script>

<script>
$(document).ready(function() {
    // Initialize DataTable
    $('#dataTable').DataTable({
        "language": {
            "url": "//cdn.datatables.net/plug-ins/1.11.5/i18n/Indonesian.json"
        }
    });

    // Toggle sidebar on mobile
    $('#mobileToggle').click(function(){
        $('#sidebar').toggleClass('active');
        $('#content-wrapper').toggleClass('mobile-sidebar-active');
    });

    // Toggle sidebar on desktop
    $('#sidebarToggle').click(function(){
        $('#sidebar').toggleClass('toggled');
        $('#content-wrapper').toggleClass('toggled');
        
        // Change icon based on state
        const icon = $(this).find('i');
        if ($('#sidebar').hasClass('toggled')) {
            icon.removeClass('fa-angle-double-left').addClass('fa-angle-double-right');
        } else {
            icon.removeClass('fa-angle-double-right').addClass('fa-angle-double-left');
        }
    });

    // Close sidebar when clicking outside on mobile
    $(document).click(function(event) {
        if ($(window).width() <= 768) {
            if (!$(event.target).closest('#sidebar, #mobileToggle').length) {
                if ($('#sidebar').hasClass('active')) {
                    $('#sidebar').removeClass('active');
                    $('#content-wrapper').removeClass('mobile-sidebar-active');
                }
            }
        }
    });
});
</script>
</body>
</html>