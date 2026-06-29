# 4.1 Simulasi Path Coverage dengan Cyclomatic Complexity

## Objek Analisis

- **Fungsi**: `createBooking(array $data): Booking`
- **Lokasi**: `app/Services/BookingService.php`
- **Tujuan**: Menentukan jumlah jalur independen minimum (basis path) dan menyusun simulasi uji path coverage.

## Cuplikan Alur Keputusan pada `createBooking()`

1. `validateBookingData($data)`
2. Hitung `passengerCount`
3. **Decision D1**: `if ($passengerCount <= 0)` -> throw `InvalidArgumentException`
4. **Decision D2**: `if (!checkSeatAvailability(...))` -> throw `Exception`
5. Jika lolos D1 dan D2 -> generate code, hitung harga, simpan booking

## Cyclomatic Complexity

Rumus:

- **V(G) = D + 1**
- D = jumlah node keputusan (`if`, `while`, `for`, dll.)

Pada fungsi `createBooking()`:

- D1: `passengerCount <= 0`
- D2: `!checkSeatAvailability(...)`
- Total D = 2

Sehingga:

- **V(G) = 2 + 1 = 3**

Artinya ada **3 jalur independen** pada level fungsi ini.

## Basis Path (Jalur Independen)

### Path P1

- Start -> validasi -> hitung penumpang -> **D1 = TRUE** -> throw `InvalidArgumentException` -> End

### Path P2

- Start -> validasi -> hitung penumpang -> **D1 = FALSE** -> cek seat -> **D2 = TRUE** -> throw `Exception` (kursi tidak tersedia) -> End

### Path P3

- Start -> validasi -> hitung penumpang -> **D1 = FALSE** -> cek seat -> **D2 = FALSE** -> generate booking code -> hitung harga -> simpan booking -> End

## Catatan Kelayakan Path

Secara implementasi saat ini, `validateBookingData()` sudah memastikan `passengers` tidak kosong.
Konsekuensinya, **P1 secara praktis menjadi infeasible** pada eksekusi normal karena akan gagal lebih awal di validasi.

Jadi untuk pengujian realistis:

- **Feasible path**: P2 dan P3
- **Infeasible path**: P1 (tetap dicatat sebagai hasil analisis struktur kode)

## Simulasi Test Case Path Coverage

| ID    | Path | Data Uji Ringkas                                                           | Expected Result                                                                                                     | Status Path              |
| ----- | ---- | -------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------- | ------------------------ |
| TC-P1 | P1   | `passengers = []`                                                          | Secara teoritis kena D1, namun aktual gagal lebih awal di `validateBookingData()` dengan `InvalidArgumentException` | Infeasible (normal flow) |
| TC-P2 | P2   | `passengers` valid (>=1), `checkSeatAvailability = false`                  | Throw `Exception` pesan kursi tidak tersedia                                                                        | Feasible                 |
| TC-P3 | P3   | `passengers` valid (>=1), `checkSeatAvailability = true`, seat class valid | Return objek `Booking` berhasil dibuat                                                                              | Feasible                 |

## Ringkasan Coverage

- Basis path dari CC: **3 path**
- Path feasible yang bisa dieksekusi normal: **2 path (P2, P3)**
- Target realistis path coverage eksekusi: **100% dari feasible path (2/2)**

## Format Laporan yang Disarankan

Untuk dikumpulkan, struktur laporan 4.1 bisa seperti ini:

1. **Tujuan Pengujian** (mengukur path coverage dengan CC)
2. **Fungsi yang diuji** (nama fungsi + lokasi file)
3. **Perhitungan Cyclomatic Complexity** (rumus + hasil)
4. **Daftar Basis Path** (P1, P2, P3)
5. **Skenario Simulasi/Test Case** (input, expected output, actual output)
6. **Hasil Coverage** (berapa path feasible yang tercakup)
7. **Temuan** (misal path infeasible karena validasi awal)
8. **Kesimpulan** (kualitas pengujian dan rekomendasi)

## Contoh Kesimpulan Singkat

"Berdasarkan analisis cyclomatic complexity pada fungsi `createBooking()`, diperoleh V(G)=3 dengan 3 basis path. Dari ketiga path tersebut, 2 path feasible dieksekusi dalam simulasi (P2 dan P3) sehingga path coverage feasible mencapai 100%. Satu path (P1) teridentifikasi infeasible pada alur normal karena telah ditangani lebih awal oleh `validateBookingData()`."
