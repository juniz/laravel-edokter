@once
<script>
    function isValidDrugQty(val) {
        var str = String(val === null || val === undefined ? '' : val).trim();
        if (!/^(?:\d+(?:\.\d+)?|\.\d+)$/.test(str)) {
            return false;
        }
        var num = Number(str);
        return Number.isFinite(num) && num > 0;
    }

    function isValidRacikanQty(val) {
        var str = String(val === null || val === undefined ? '' : val).trim();
        if (!/^\d+$/.test(str)) {
            return false;
        }
        var num = Number(str);
        return Number.isSafeInteger(num) && num > 0;
    }

    function validateDrugQtyList(jumlahList) {
        if (!Array.isArray(jumlahList) || jumlahList.length === 0) {
            Swal.fire({
                title: 'Peringatan',
                text: 'Jumlah obat wajib diisi dan harus lebih dari 0',
                icon: 'warning',
                confirmButtonText: 'Ok'
            });
            return false;
        }
        for (var idx = 0; idx < jumlahList.length; idx++) {
            if (!isValidDrugQty(jumlahList[idx])) {
                Swal.fire({
                    title: 'Peringatan',
                    text: 'Jumlah obat wajib diisi dan harus lebih dari 0',
                    icon: 'warning',
                    confirmButtonText: 'Ok'
                });
                return false;
            }
        }
        return true;
    }

    function validateRacikanQty(jumlahRacikan, jmlList) {
        if (!isValidRacikanQty(jumlahRacikan)) {
            Swal.fire({
                title: 'Peringatan',
                text: 'Jumlah racikan wajib diisi, berupa bilangan bulat lebih dari 0',
                icon: 'warning',
                confirmButtonText: 'Ok'
            });
            return false;
        }
        return validateDrugQtyList(jmlList);
    }

    $(document).on('click', '.remove-copy-resep-row', function(e) {
        e.preventDefault();
        $(this).closest('tr').remove();
    });
</script>
@endonce
