</main>
</div>
<div class="modal fade" id="logoutModal" tabindex="-1" aria-labelledby="logoutTitle" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-sm"><form method="post" action="logout.php" class="modal-content text-center p-3"><?= csrf_field() ?>
    <div class="mx-auto mb-3 logout-ic"><i class="bi bi-box-arrow-right"></i></div>
    <h5 class="modal-title" id="logoutTitle">Sign out?</h5>
    <p class="text-secondary mt-1 mb-4">You will need to sign in again to continue.</p>
    <div class="d-flex gap-2"><button type="button" class="btn btn-outline-secondary flex-fill" data-bs-dismiss="modal">Stay signed in</button>
    <button class="btn btn-brand flex-fill">Sign out</button></div>
  </form></div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="assets/app.js"></script>
</body></html>
