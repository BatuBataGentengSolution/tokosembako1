# program_port_jaringan.py
nama = input("masukkan nama mahasiswa:")
print("\nDaftar port layanan jaringan")
print("1. HTTP")
print("2. HTTPS")
print("3. DNS")
print("4. SSH")
pilihan = input("Pilih layanan (1-4): ")
if pilihan == "1":
    print("HTTP menggunakan port 80")
elif pilihan == "2":
    print("HTTPS menggunakan port 443")
elif pilihan == "3":
    print("DNS umumnya menggunakan port 53")
elif pilihan == "4":
    print("SSH menggunakan port 22")
else:
    print("Pilihan tidak tersedia")
    print("Mahasiswa: ", nama)