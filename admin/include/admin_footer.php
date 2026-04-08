</main>

    <footer class="text-center py-3 border-top mt-5" style="margin-left: 250px; background-color: #ffffff;">
        <p class="mb-0">&copy; <?php echo date("Y"); ?> Admin Panel.</p>
        <p class="mb-0 mt-1"><small>Designed and developed by: MUHAMMAD KAMRAN HANIF (BC210412455)</small></p>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
<?php
if (isset($conn)) {
    $conn->close();
}
?>