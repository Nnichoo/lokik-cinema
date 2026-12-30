package lokik.model;

/** Interface untuk objek yang bisa dicetak sebagai teks, misalnya tiket dan laporan. */
public interface Cetakable {
    /** Nama berkas yang disarankan, tanpa akhiran. */
    String namaBerkas();

    String cetak();
}
