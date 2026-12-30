package lokik.ui;

import java.awt.Component;
import java.awt.Container;
import java.awt.Dimension;
import java.awt.Insets;
import java.awt.LayoutManager;
import java.util.ArrayList;
import java.util.List;

/**
 * Dasar semua tata letak di aplikasi. Bedanya dengan layout bawaan Swing: tinggi dihitung dari lebar yang tersedia,
 * sehingga teks panjang bisa turun baris dan kisi bisa mengubah jumlah kolomnya.
 */
abstract class TataLetak implements LayoutManager {
    protected final int jarak;

    protected TataLetak(int jarak) { this.jarak = jarak; }

    /** Menghitung tinggi isi untuk lebar tertentu. Posisi komponen baru diubah jika pasang bernilai true. */
    protected abstract int atur(List<Component> isi, int x, int y, int lebar, boolean pasang);

    /** Lebar yang diinginkan jika tidak dibatasi. */
    protected abstract int lebarWajar(List<Component> isi);

    protected static int tinggi(Component c, int lebar) {
        // JTextArea hanya menghitung turun baris jika lebar dan tingginya lebih dari nol.
        if (c.getWidth() != lebar || c.getHeight() == 0) c.setSize(lebar, Math.max(1, c.getHeight()));
        return c.getPreferredSize().height;
    }

    private static List<Component> terlihat(Container induk) {
        List<Component> hasil = new ArrayList<>();
        for (Component c : induk.getComponents()) if (c.isVisible()) hasil.add(c);
        return hasil;
    }

    @Override public Dimension preferredLayoutSize(Container induk) {
        Insets tepi = induk.getInsets();
        List<Component> isi = terlihat(induk);
        int wajar = lebarWajar(isi);
        int lebar = induk.getWidth() > 0 ? induk.getWidth() - tepi.left - tepi.right : wajar;
        return new Dimension(wajar + tepi.left + tepi.right, atur(isi, 0, 0, lebar, false) + tepi.top + tepi.bottom);
    }

    @Override public void layoutContainer(Container induk) {
        Insets tepi = induk.getInsets();
        atur(terlihat(induk), tepi.left, tepi.top, induk.getWidth() - tepi.left - tepi.right, true);
    }

    @Override public Dimension minimumLayoutSize(Container induk) { return new Dimension(0, 0); }
    @Override public void addLayoutComponent(String nama, Component c) {}
    @Override public void removeLayoutComponent(Component c) {}

    /** Komponen bersusun dari atas ke bawah, masing-masing selebar induknya. */
    static class Kolom extends TataLetak {
        Kolom(int jarak) { super(jarak); }

        @Override protected int atur(List<Component> isi, int x, int y, int lebar, boolean pasang) {
            int bawah = y;
            for (Component c : isi) {
                int t = tinggi(c, lebar);
                if (pasang) c.setBounds(x, bawah, lebar, t);
                bawah += t + jarak;
            }
            return isi.isEmpty() ? 0 : bawah - jarak - y;
        }

        @Override protected int lebarWajar(List<Component> isi) {
            int l = 0;
            for (Component c : isi) l = Math.max(l, c.getPreferredSize().width);
            return l;
        }
    }

    /** Komponen berjajar ke samping. Bobot 0 berarti selebar isinya, selain itu berbagi sisa lebar. */
    static class Jajar extends TataLetak {
        private final boolean tengah;
        private final double[] bobot;

        Jajar(int jarak, boolean tengah, double... bobot) {
            super(jarak);
            this.tengah = tengah;
            this.bobot = bobot;
        }

        private double bobot(int i) { return i < bobot.length ? bobot[i] : 0; }

        @Override protected int atur(List<Component> isi, int x, int y, int lebar, boolean pasang) {
            int[] l = new int[isi.size()];
            int sisa = lebar - jarak * Math.max(0, isi.size() - 1);
            double jumlah = 0;
            for (int i = 0; i < l.length; i++) {
                if (bobot(i) == 0) sisa -= l[i] = isi.get(i).getPreferredSize().width;
                jumlah += bobot(i);
            }
            int maks = 0;
            for (int i = 0; i < l.length; i++) {
                if (bobot(i) > 0) l[i] = Math.max(0, (int) (sisa * bobot(i) / jumlah));
                maks = Math.max(maks, tinggi(isi.get(i), l[i]));
            }
            for (int i = 0; pasang && i < l.length; i++) {
                int t = isi.get(i).getPreferredSize().height;
                isi.get(i).setBounds(x, tengah ? y + (maks - t) / 2 : y, l[i], t);
                x += l[i] + jarak;
            }
            return maks;
        }

        @Override protected int lebarWajar(List<Component> isi) {
            int l = jarak * Math.max(0, isi.size() - 1);
            for (Component c : isi) l += c.getPreferredSize().width;
            return l;
        }
    }

    /** Seperti teks: berjajar ke samping, lalu turun baris jika tidak muat. */
    static class Alir extends TataLetak {
        Alir(int jarak) { super(jarak); }

        @Override protected int atur(List<Component> isi, int x, int y, int lebar, boolean pasang) {
            int kiri = 0, atas = 0, tinggiBaris = 0;
            for (Component c : isi) {
                Dimension d = c.getPreferredSize();
                int l = Math.min(d.width, lebar);
                if (kiri > 0 && kiri + l > lebar) {
                    kiri = 0;
                    atas += tinggiBaris + jarak;
                    tinggiBaris = 0;
                }
                if (pasang) c.setBounds(x + kiri, y + atas, l, d.height);
                kiri += l + jarak;
                tinggiBaris = Math.max(tinggiBaris, d.height);
            }
            return atas + tinggiBaris;
        }

        @Override protected int lebarWajar(List<Component> isi) {
            int l = jarak * Math.max(0, isi.size() - 1);
            for (Component c : isi) l += c.getPreferredSize().width;
            return l;
        }
    }

    /** Kisi dengan kolom sama lebar. Jumlah kolom mengikuti lebar jendela. */
    static class Kisi extends TataLetak {
        private final int lebarMinimum;

        Kisi(int lebarMinimum, int jarak) {
            super(jarak);
            this.lebarMinimum = lebarMinimum;
        }

        @Override protected int atur(List<Component> isi, int x, int y, int lebar, boolean pasang) {
            int kolom = Math.max(1, (lebar + jarak) / (lebarMinimum + jarak));
            int l = (lebar - jarak * (kolom - 1)) / kolom, atas = 0;
            for (int awal = 0; awal < isi.size(); awal += kolom) {
                int akhir = Math.min(isi.size(), awal + kolom), maks = 0;
                for (int i = awal; i < akhir; i++) maks = Math.max(maks, tinggi(isi.get(i), l));
                for (int i = awal; pasang && i < akhir; i++) {
                    isi.get(i).setBounds(x + (i - awal) * (l + jarak), y + atas, l, maks);
                }
                atas += maks + jarak;
            }
            return Math.max(0, atas - jarak);
        }

        @Override protected int lebarWajar(List<Component> isi) { return lebarMinimum; }
    }
}
