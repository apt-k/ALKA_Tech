document.addEventListener(
    'DOMContentLoaded',
    function () {

        document.querySelectorAll(
            '[data-ongkir-widget]'
        ).forEach(function (widget) {

            const form = widget.closest('form');

            if (!form) {
                return;
            }

            const fields = widget.querySelectorAll(
                '[data-ongkir-field]'
            );

            const tombolCari = widget.querySelector(
                '[data-ongkir-cari]'
            );

            const tombolHitung = widget.querySelector(
                '[data-ongkir-hitung]'
            );

            const hasil = widget.querySelector(
                '[data-ongkir-hasil]'
            );

            const pilihan = widget.querySelector(
                '[data-ongkir-pilihan]'
            );

            const linkMaps = widget.querySelector(
                '[data-ongkir-maps]'
            );

            const jenisLokasi = widget.querySelector(
                '[data-ongkir-jenis]'
            );

            const pesan = widget.querySelector(
                '[data-ongkir-pesan]'
            );

            const csrf = form.querySelector(
                '[name="_token"]'
            );

            const tombolSubmit = form.querySelectorAll(
                'button[type="submit"], input[type="submit"]'
            );

            if (
                !tombolCari ||
                !tombolHitung ||
                !hasil ||
                !pilihan ||
                !linkMaps ||
                !jenisLokasi ||
                !pesan ||
                !csrf
            ) {
                return;
            }

            let daftarLokasi = [];

            let estimasi = null;

            let versi = 0;

            let sedangMemproses = false;


            // Format rupiah
            function rupiah(nominal) {

                return 'Rp ' + Number(nominal)
                    .toLocaleString('id-ID');

            }


            // Format jarak
            function formatJarak(jarak) {

                return Number(jarak).toLocaleString(
                    'id-ID',
                    {
                        maximumFractionDigits: 3
                    }
                );

            }


            // Mengambil data alamat
            function dataAlamat() {

                const data = {};

                fields.forEach(function (field) {

                    data[field.name] =
                        field.value.trim();

                });

                return data;

            }


            // Memastikan alamat sudah diisi
            function validasiAlamat() {

                for (const field of fields) {

                    if (!field.reportValidity()) {

                        field.focus();

                        return false;

                    }

                }

                return true;

            }


            // Menampilkan pesan
            function tampilkanPesan(
                teks,
                error = false
            ) {

                pesan.textContent = teks;

                pesan.style.color = error
                    ? '#dc2626'
                    : '';

            }


            // Mengatur tombol checkout
            function aktifkanSubmit(aktif) {

                tombolSubmit.forEach(function (button) {

                    button.disabled = !aktif;

                });

            }


            // Mengatur tombol pencarian lokasi
            function aturTombol() {

                tombolCari.disabled =
                    sedangMemproses;

                pilihan.disabled =
                    sedangMemproses ||
                    daftarLokasi.length === 0;

                tombolHitung.disabled =
                    sedangMemproses ||
                    !pilihan.value;

            }


            // Mengosongkan ongkos kirim
            function resetOngkir() {

                estimasi = null;

                form.querySelectorAll(
                    '[data-ongkir-nominal]'
                ).forEach(function (element) {

                    element.textContent =
                        'Belum dihitung';

                });

                form.querySelectorAll(
                    '[data-ongkir-jarak]'
                ).forEach(function (element) {

                    element.textContent =
                        'Jarak belum dihitung';

                });

                form.querySelectorAll(
                    '[data-ongkir-total]'
                ).forEach(function (element) {

                    element.textContent = '—';

                });

                aktifkanSubmit(false);

            }


            // Menghapus hasil lokasi lama
            function resetLokasi() {

                versi++;

                daftarLokasi = [];

                pilihan.replaceChildren(
                    new Option(
                        'Pilih lokasi yang sesuai',
                        ''
                    )
                );

                hasil.hidden = true;

                linkMaps.hidden = true;

                linkMaps.removeAttribute('href');

                jenisLokasi.textContent = '';

                resetOngkir();

                aturTombol();

            }


            // Memanggil endpoint Laravel
            async function request(url, data) {

                const response = await fetch(
                    url,
                    {
                        method: 'POST',

                        credentials: 'same-origin',

                        headers: {
                            'Content-Type':
                                'application/json',

                            'Accept':
                                'application/json',

                            'X-CSRF-TOKEN':
                                csrf.value,
                        },

                        body: JSON.stringify(data)
                    }
                );

                const hasil = await response.json()
                    .catch(function () {

                        return null;

                    });

                if (!response.ok || !hasil) {

                    const error = hasil?.errors;

                    const pesanError = error
                        ? Object.values(error).flat()[0]
                        : hasil?.message;

                    throw new Error(
                        pesanError ||
                        'Terjadi kesalahan saat memproses lokasi.'
                    );

                }

                return hasil;

            }


            // Alamat berubah: hasil sebelumnya tidak berlaku
            fields.forEach(function (field) {

                field.addEventListener(
                    'input',
                    function () {

                        resetLokasi();

                        tampilkanPesan(
                            'Alamat berubah. Silakan cari lokasi kembali.'
                        );

                    }
                );

            });


            // Mencari lokasi secara otomatis
            tombolCari.addEventListener(
                'click',
                async function () {

                    if (
                        sedangMemproses ||
                        !validasiAlamat()
                    ) {
                        return;
                    }

                    resetLokasi();

                    sedangMemproses = true;

                    const versiPermintaan = versi;

                    const teksAwal =
                        tombolCari.innerHTML;

                    tombolCari.textContent =
                        'Mencari lokasi...';

                    tampilkanPesan(
                        'Sedang mencari lokasi pengiriman.'
                    );

                    aturTombol();

                    try {

                        const data = await request(
                            widget.dataset.urlCari,
                            dataAlamat()
                        );

                        if (
                            versiPermintaan !== versi
                        ) {
                            return;
                        }

                        if (
                            !Array.isArray(data.lokasi) ||
                            data.lokasi.length === 0
                        ) {

                            throw new Error(
                                'Lokasi belum ditemukan.'
                            );

                        }

                        daftarLokasi = data.lokasi;

                        daftarLokasi.forEach(
                            function (lokasi) {

                                const option = new Option(
                                    lokasi.label,
                                    lokasi.id
                                );

                                pilihan.appendChild(
                                    option
                                );

                            }
                        );

                        hasil.hidden = false;

                        tampilkanPesan(
                            'Pilih lokasi yang sesuai, kemudian hitung ongkos kirim.'
                        );

                    } catch (error) {

                        if (
                            versiPermintaan === versi
                        ) {

                            tampilkanPesan(
                                error.message,
                                true
                            );

                        }

                    } finally {

                        sedangMemproses = false;

                        tombolCari.innerHTML =
                            teksAwal;

                        aturTombol();

                    }

                }
            );


            // Pelanggan memilih lokasi hasil pencarian
            pilihan.addEventListener(
                'change',
                function () {

                    versi++;

                    resetOngkir();

                    const lokasi = daftarLokasi.find(
                        function (item) {

                            return item.id ===
                                pilihan.value;

                        }
                    );

                    if (!lokasi) {

                        linkMaps.hidden = true;

                        jenisLokasi.textContent = '';

                        aturTombol();

                        return;

                    }

                    jenisLokasi.textContent =
                        lokasi.jenis + ' · ';

                    linkMaps.href =
                        lokasi.map_url;

                    linkMaps.hidden = false;

                    tampilkanPesan(
                        'Periksa lokasi yang dipilih, lalu hitung ongkos kirim.'
                    );

                    aturTombol();

                }
            );


            // Menghitung ongkir
            tombolHitung.addEventListener(
                'click',
                async function () {

                    if (
                        sedangMemproses ||
                        !pilihan.value ||
                        !validasiAlamat()
                    ) {
                        return;
                    }

                    resetOngkir();

                    sedangMemproses = true;

                    const versiPermintaan = ++versi;

                    const teksAwal =
                        tombolHitung.innerHTML;

                    tombolHitung.textContent =
                        'Menghitung ongkir...';

                    tampilkanPesan(
                        'Sedang menghitung jarak dari toko.'
                    );

                    aturTombol();

                    try {

                        const data = await request(
                            widget.dataset.urlHitung,
                            {
                                ...dataAlamat(),

                                titik_kirim:
                                    pilihan.value,
                            }
                        );

                        if (
                            versiPermintaan !== versi
                        ) {
                            return;
                        }

                        if (
                            !Number.isFinite(
                                Number(data.ongkir)
                            )
                            || !Number.isFinite(
                                Number(data.jarak_km)
                            )
                            || !Number.isFinite(
                                Number(data.expires_at)
                            )
                            || Number(data.ongkir) < 0
                        ) {

                            throw new Error(
                                'Hasil perhitungan ongkir tidak valid.'
                            );

                        }

                        estimasi = data;


                        // Memperbarui ongkos kirim
                        form.querySelectorAll(
                            '[data-ongkir-nominal]'
                        ).forEach(function (element) {

                            element.textContent =
                                rupiah(data.ongkir);

                        });


                        // Memperbarui jarak pengiriman
                        form.querySelectorAll(
                            '[data-ongkir-jarak]'
                        ).forEach(function (element) {

                            element.textContent =
                                'Jarak: ' +
                                formatJarak(
                                    data.jarak_km
                                ) +
                                ' km';

                        });


                        // Memperbarui total pembayaran
                        form.querySelectorAll(
                            '[data-ongkir-total]'
                        ).forEach(function (element) {

                            const subtotal = Number(
                                element.dataset.subtotal || 0
                            );

                            element.textContent =
                                rupiah(
                                    subtotal +
                                    Number(data.ongkir)
                                );

                        });

                        tampilkanPesan(
                            'Ongkos kirim berhasil dihitung.'
                        );

                        aktifkanSubmit(true);

                    } catch (error) {

                        if (
                            versiPermintaan === versi
                        ) {

                            resetOngkir();

                            tampilkanPesan(
                                error.message,
                                true
                            );

                        }

                    } finally {

                        sedangMemproses = false;

                        tombolHitung.innerHTML =
                            teksAwal;

                        aturTombol();

                    }

                }
            );


            // Mencegah pengajuan tanpa ongkir yang valid
            form.addEventListener(
                'submit',
                function (event) {

                    const sekarang = Math.floor(
                        Date.now() / 1000
                    );

                    if (
                        sedangMemproses ||
                        !estimasi ||
                        Number(
                            estimasi.expires_at
                        ) <= sekarang
                    ) {

                        event.preventDefault();

                        event.stopImmediatePropagation();

                        resetOngkir();

                        tampilkanPesan(
                            'Silakan hitung kembali ongkos kirim sebelum melanjutkan.',
                            true
                        );

                    }

                },
                true
            );


            // Kondisi awal
            resetLokasi();

        });

    }
);