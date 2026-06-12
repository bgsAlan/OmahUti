
    document.addEventListener("DOMContentLoaded", function() {

        document.querySelectorAll(".add-to-cart-btn").forEach(button => {

            button.addEventListener("click", function() {

                const id = this.dataset.id;
                const btn = this;

                btn.disabled = true;

                fetch("keranjang.php", {
                        method: "POST",
                        headers: {
                            "Content-Type": "application/x-www-form-urlencoded",
                            "X-Requested-With": "XMLHttpRequest"
                        },
                        body: "aksi=tambah&id_produk=" + encodeURIComponent(id)
                    })
                    .then(response => response.json())
                    .then(data => {

                        if (data.status === "ok") {

                            document.getElementById("jumlahKeranjang")
                                .textContent = data.total_item;

                            document.getElementById("btnLanjutKeranjang")
                                .classList.remove("d-none");

                            btn.innerHTML =
                                '<i class="fa-solid fa-check me-1"></i> Ditambah';

                            setTimeout(() => {
                                btn.innerHTML =
                                    '<i class="fa-solid fa-cart-plus me-1"></i> Pesan';
                                btn.disabled = false;
                            }, 1000);

                        } else {

                            alert(data.pesan || "Gagal menambahkan produk");
                            btn.disabled = false;

                        }

                    })
                    .catch(error => {

                        console.error(error);
                        alert("Gagal terhubung ke keranjang");
                        btn.disabled = false;

                    });

            });

        });

    });