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

    // Kandungan dihitung dalam satuan yang sama dengan kapasitas (mg). Satuan lain
    // dan format ribuan yang ambigu ("1,000") ditolak agar dosis tidak salah hitung.
    function parseKandungan(val) {
        var str = String(val === null || val === undefined ? '' : val).trim();
        var match = /^(\d+(?:[.,]\d+)?|[.,]\d+)\s*(?:mg)?$/i.exec(str);
        if (!match || /^[1-9]\d{0,2},\d{3}$/.test(match[1])) {
            return NaN;
        }
        return Number(match[1].replace(',', '.'));
    }

    function formatHasilHitung(num, digits) {
        return Number.isFinite(num) ? num.toFixed(digits) : '';
    }

    function validateRacikanQty(jumlahRacikan, jmlList, kandunganList) {
        if (!isValidRacikanQty(jumlahRacikan)) {
            Swal.fire({
                title: 'Peringatan',
                text: 'Jumlah racikan wajib diisi, berupa bilangan bulat lebih dari 0',
                icon: 'warning',
                confirmButtonText: 'Ok'
            });
            return false;
        }
        if (Array.isArray(jmlList) && Array.isArray(kandunganList)) {
            for (var idx = 0; idx < jmlList.length; idx++) {
                if (!isValidDrugQty(jmlList[idx]) && !(parseKandungan(kandunganList[idx]) > 0)) {
                    Swal.fire({
                        title: 'Peringatan',
                        text: 'Kandungan obat baris ke-' + (idx + 1) + ' harus berupa angka dalam mg, contoh: 1.3 atau 1.3 mg',
                        icon: 'warning',
                        confirmButtonText: 'Ok'
                    });
                    return false;
                }
            }
        }
        return validateDrugQtyList(jmlList);
    }

    $(document).on('click', '.remove-copy-resep-row', function(e) {
        e.preventDefault();
        $(this).closest('tr').remove();
    });
</script>
@endonce
