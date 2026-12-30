package lokik.net;

/** Kegagalan dari server atau jaringan. Pesannya sudah siap ditampilkan kepada pengguna. */
public class ApiException extends Exception {
    private static final long serialVersionUID = 1L;
    private final int kode;

    public ApiException(int kode, String pesan) {
        super(pesan);
        this.kode = kode;
    }

    /** Kode HTTP, atau 0 jika server tidak terjangkau. */
    public int getKode() { return kode; }
    public boolean isHarusMasuk() { return kode == 401; }
}
