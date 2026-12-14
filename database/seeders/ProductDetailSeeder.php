<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

class ProductDetailSeeder extends Seeder
{
    /**
     * Seed product detail columns (and image path if available) for all 43 products.
     */
    public function run(): void
    {
        foreach ($this->productDetails() as $slug => $details) {
            $attributes = [
                'description' => $details['description'],
                'composition' => json_encode($details['composition'], JSON_UNESCAPED_UNICODE),
                'nutrition' => json_encode($details['nutrition'], JSON_UNESCAPED_UNICODE),
                'storage' => $details['storage'],
                'shelf_life' => $details['shelf_life'],
                'serving_suggestion' => $details['serving_suggestion'],
            ];

            $imagePath = "products/{$slug}.jpg";
            if (Storage::disk('public')->exists($imagePath)) {
                $attributes['image'] = $imagePath;
            }

            Product::withTrashed()
                ->where('slug', $slug)
                ->update($attributes);
        }
    }

    /**
     * @return array<string, array{
     *     description: string,
     *     composition: list<string>,
     *     nutrition: array<string, string>,
     *     storage: string,
     *     shelf_life: string,
     *     serving_suggestion: string
     * }>
     */
    private function productDetails(): array
    {
        return array_merge(
            $this->bluderProducts(),
            $this->otherBreadProducts(),
            $this->sweetBreadProducts(),
            $this->cakeAndRollProducts(),
            $this->coffeeProducts(),
            $this->brownieProducts(),
        );
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function bluderProducts(): array
    {
        $baseDough = ['Tepung terigu protein tinggi', 'Kuning telur ayam', 'Mentega dan margarin', 'Susu bubuk dan susu cair', 'Gula pasir, ragi roti, dan garam'];
        $storage = 'Simpan dalam wadah kedap udara di suhu ruang yang sejuk dan kering, jauh dari sinar matahari langsung.';
        $shelfLife = '2–3 hari pada suhu ruang';
        $serving = 'Nikmati langsung selagi empuk, atau hangatkan sebentar di oven/air fryer suhu rendah 2–3 menit agar aroma mentega kembali keluar.';

        return [
            'roti-nutella-bluder' => $this->entry(
                'Roti Bluder bertekstur lembut berserat halus dengan isian selai cokelat hazelnut Nutella yang lumer dan kaya rasa di setiap gigitan.',
                [...$baseDough, 'Selai cokelat hazelnut (Nutella)', 'Alergen: mengandung gluten (gandum), telur, susu, kacang hazelnut, dan kedelai'],
                $this->nutrition('1 buah (±85 g)', '±280–310 kkal', '±36 g', '±7 g', '±12 g'),
                $storage,
                $shelfLife,
                $serving,
            ),
            'bluder-tanpa-isi' => $this->entry(
                'Roti Bluder klasik tanpa isian dengan serat roti yang sangat lembut, wangi mentega susu, dan rasa manis gurih seimbang.',
                [...$baseDough, 'Alergen: mengandung gluten (gandum), telur, dan susu'],
                $this->nutrition('1 buah (±70 g)', '±210–240 kkal', '±31 g', '±6 g', '±8 g'),
                $storage,
                $shelfLife,
                'Cocok disantap langsung bersama teh atau kopi hangat, atau diolesi mentega dan selai favorit.',
            ),
            'keju-bluder' => $this->entry(
                'Roti Bluder bertekstur kapas dengan isian dan taburan keju cheddar gurih yang menyatu dengan adonan manis lembut.',
                [...$baseDough, 'Keju cheddar parut', 'Alergen: mengandung gluten (gandum), telur, dan susu'],
                $this->nutrition('1 buah (±80 g)', '±250–280 kkal', '±31 g', '±8 g', '±11 g'),
                $storage,
                $shelfLife,
                $serving,
            ),
            'bluberry-bluder' => $this->entry(
                'Roti Bluder empuk dengan isian selai blueberry beraroma segar dan sentuhan rasa manis asam yang ringan.',
                [...$baseDough, 'Selai buah blueberry', 'Alergen: mengandung gluten (gandum), telur, dan susu'],
                $this->nutrition('1 buah (±80 g)', '±240–270 kkal', '±38 g', '±6 g', '±8 g'),
                $storage,
                $shelfLife,
                $serving,
            ),
            'choco-crunchy-bluder' => $this->entry(
                'Roti Bluder empuk berisi saus cokelat dengan tekstur renyah choco malt crunchy di setiap suapan.',
                [...$baseDough, 'Selai cokelat renyah (choco crunchy) dan malt', 'Alergen: mengandung gluten (gandum), telur, susu, dan kedelai'],
                $this->nutrition('1 buah (±85 g)', '±280–310 kkal', '±38 g', '±6 g', '±12 g'),
                $storage,
                $shelfLife,
                'Nikmati langsung pada suhu ruang untuk mempertahankan tekstur renyah isian choco crunchy.',
            ),
            'tiramisu-bluder' => $this->entry(
                'Roti Bluder empuk berisi krim tiramisu lembut dengan perpaduan aroma kopi, cokelat, dan keju mascarpone.',
                [...$baseDough, 'Pasta krim tiramisu dan bubuk kakao', 'Alergen: mengandung gluten (gandum), telur, susu, dan kedelai'],
                $this->nutrition('1 buah (±80 g)', '±260–290 kkal', '±35 g', '±6 g', '±10 g'),
                $storage,
                $shelfLife,
                $serving,
            ),
        ];
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function otherBreadProducts(): array
    {
        $breadDough = ['Tepung terigu protein tinggi', 'Telur ayam', 'Mentega / margarin', 'Susu bubuk', 'Gula pasir, ragi roti, dan garam'];
        $sweetStorage = 'Simpan dalam wadah tertutup rapat pada suhu ruang yang sejuk, hindari tempat lembap atau panas.';
        $savoryStorage = 'Simpan dalam wadah tertutup di suhu ruang sejuk. Jika disimpan lebih dari 1 hari, masukkan ke kulkas (chiller).';

        return [
            'blueberry-cheese' => $this->entry(
                'Roti lembut dengan kombinasi selai blueberry manis segar dan krim keju gurih yang seimbang.',
                [...$breadDough, 'Selai blueberry', 'Krim keju dan keju cheddar', 'Alergen: mengandung gluten (gandum), telur, dan susu'],
                $this->nutrition('1 buah (±80 g)', '±245–275 kkal', '±36 g', '±7 g', '±9 g'),
                $sweetStorage,
                '2–3 hari pada suhu ruang',
                'Sajikan langsung sebagai teman minum teh atau kopi di pagi dan sore hari.',
            ),
            'roti-abon' => $this->entry(
                'Roti gurih bertekstur empuk dengan olesan saus mayo manis gurih dan taburan abon sapi melimpah di bagian atas.',
                [...$breadDough, 'Abon sapi gurih', 'Mayones dan saus salad manis', 'Alergen: mengandung gluten (gandum), telur, susu, dan kedelai'],
                $this->nutrition('1 buah (±80 g)', '±250–280 kkal', '±29 g', '±10 g', '±11 g'),
                $savoryStorage,
                '1–2 hari suhu ruang atau 3 hari di kulkas',
                'Paling nikmat disantap langsung di hari pembelian, atau hangatkan singkat 2 menit sebelum disajikan.',
            ),
            'roti-pizza' => $this->entry(
                'Roti panggang ala pizza dengan topping saus tomat berbumbu, potongan sosis, paprika/jagung, dan keju leleh.',
                [...$breadDough, 'Saus tomat pizza dan rempah oregano', 'Potongan sosis ayam/sapi dan keju parut', 'Alergen: mengandung gluten (gandum), telur, susu, dan kedelai'],
                $this->nutrition('1 buah (±90 g)', '±240–275 kkal', '±30 g', '±9 g', '±10 g'),
                $savoryStorage,
                '1–2 hari suhu ruang atau 3 hari di kulkas',
                'Hangatkan di oven atau microwave selama 30–60 detik agar keju dan aroma sausnya kembali hangat menggugah selera.',
            ),
            'roti-sosis' => $this->entry(
                'Roti gurih lembut dengan isian sosis utuh berbalut saus tomat, mayones, dan taburan keju atau oregano.',
                [...$breadDough, 'Sosis daging olahan', 'Mayones dan saus sambal/tomat', 'Alergen: mengandung gluten (gandum), telur, susu, dan kedelai'],
                $this->nutrition('1 buah (±85 g)', '±245–275 kkal', '±28 g', '±9 g', '±11 g'),
                $savoryStorage,
                '1–2 hari suhu ruang atau 3 hari di kulkas',
                'Cocok untuk sarapan praktis; lebih nikmat dihangatkan sebentar sebelum disantap.',
            ),
            'keju-moza' => $this->entry(
                'Roti panggang gurih dengan isian keju mozzarella yang lembut dan mulur saat masih hangat.',
                [...$breadDough, 'Keju mozzarella dan keju cheddar', 'Alergen: mengandung gluten (gandum), telur, dan susu'],
                $this->nutrition('1 buah (±85 g)', '±260–290 kkal', '±29 g', '±10 g', '±12 g'),
                $savoryStorage,
                '2 hari suhu ruang atau 3–4 hari di kulkas',
                'Hangatkan di oven atau air fryer 2–3 menit sebelum dimakan agar keju mozzarella kembali meleleh.',
            ),
            'roti-sisir-butterclasic' => $this->entry(
                'Roti sisir klasik berlapis olesan mentega dan gula yang harum, gurih, dan mudah disobek per lembar.',
                [...$breadDough, 'Olesan mentega klasik dan taburan gula halus', 'Alergen: mengandung gluten (gandum), telur, dan susu'],
                $this->nutrition('2 lembar (±70 g)', '±220–250 kkal', '±31 g', '±5 g', '±9 g'),
                $sweetStorage,
                '3 hari pada suhu ruang',
                'Sobek per lembar dan nikmati langsung atau panggang sebentar hingga pinggirannya sedikit renyah.',
            ),
            'roti-sarang-lebah' => $this->entry(
                'Roti bundar susun berbentuk sarang lebah yang sangat empuk dengan siraman saus manis karamel/madu dan taburan wijen atau keju.',
                [...$breadDough, 'Saus karamel/madu manis', 'Keju/krim isian dan biji wijen', 'Alergen: mengandung gluten (gandum), telur, susu, dan wijen'],
                $this->nutrition('1 porsi / 2 sobekan (±85 g)', '±250–280 kkal', '±36 g', '±6 g', '±9 g'),
                $sweetStorage,
                '2–3 hari pada suhu ruang',
                'Cocok untuk sajian keluarga; sobek per bagian dan sajikan hangat bersama teh atau kopi.',
            ),
            'roti-sobek' => $this->entry(
                'Roti sobek ukuran loyang keluarga yang empuk dan berserat halus, praktis untuk dinikmati bersama.',
                [...$breadDough, 'Aneka isian cokelat/keju/susu sesuai varian loyang', 'Alergen: mengandung gluten (gandum), telur, susu, dan lesitin kedelai'],
                $this->nutrition('1 porsi / 2 sobekan (±80 g)', '±240–270 kkal', '±34 g', '±6 g', '±9 g'),
                $sweetStorage,
                '2–3 hari pada suhu ruang',
                'Sobek sesuai bagian untuk sarapan keluarga atau bekal perjalanan.',
            ),
        ];
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function sweetBreadProducts(): array
    {
        $dough = ['Tepung terigu', 'Telur ayam', 'Margarin dan mentega', 'Susu bubuk', 'Gula pasir, ragi roti, dan garam'];
        $storage = 'Simpan dalam wadah atau kemasan tertutup rapat pada suhu ruang yang sejuk dan kering.';
        $shelfLife = '2–3 hari pada suhu ruang';
        $serving = 'Nikmati langsung sebagai camilan atau sarapan praktis bersama susu, teh, atau kopi.';

        return [
            'roti-manis-strawberry' => $this->entry(
                'Roti manis lembut dengan isian selai stroberi manis segar yang disukai anak-anak maupun dewasa.',
                [...$dough, 'Selai buah stroberi', 'Alergen: mengandung gluten (gandum), telur, dan susu'],
                $this->nutrition('1 buah (±70 g)', '±210–240 kkal', '±35 g', '±5 g', '±6 g'),
                $storage,
                $shelfLife,
                $serving,
            ),
            'roti-manis-nanas' => $this->entry(
                'Roti manis empuk berisi selai nanas harum dengan perpaduan rasa manis dan asam segar khas buah tropis.',
                [...$dough, 'Selai buah nanas', 'Alergen: mengandung gluten (gandum), telur, dan susu'],
                $this->nutrition('1 buah (±70 g)', '±210–240 kkal', '±35 g', '±5 g', '±6 g'),
                $storage,
                $shelfLife,
                $serving,
            ),
            'roti-manis-kelapa' => $this->entry(
                'Roti manis tradisional dengan isian unti kelapa parut manis yang wangi dan gurih.',
                [...$dough, 'Kelapa parut manis (unti kelapa) dan gula', 'Alergen: mengandung gluten (gandum), telur, dan susu'],
                $this->nutrition('1 buah (±75 g)', '±230–260 kkal', '±34 g', '±5 g', '±9 g'),
                'Simpan dalam wadah tertutup di suhu ruang sejuk; masukkan kulkas jika ingin disimpan lebih dari 1 hari.',
                '1–2 hari suhu ruang atau 3 hari di kulkas',
                'Paling lezat dinikmati di hari pembelian bersama teh hangat.',
            ),
            'roti-manis-selai-kacang' => $this->entry(
                'Roti manis empuk dengan isian selai kacang tanah gurih manis yang creamy dan mengenyangkan.',
                [...$dough, 'Selai kacang tanah panggang', 'Alergen: mengandung gluten (gandum), telur, susu, dan kacang tanah'],
                $this->nutrition('1 buah (±75 g)', '±245–275 kkal', '±31 g', '±8 g', '±10 g'),
                $storage,
                $shelfLife,
                $serving,
            ),
            'roti-manis-coklat' => $this->entry(
                'Roti manis empuk dengan isian pasta cokelat lembut dan pekat di bagian tengah.',
                [...$dough, 'Pasta cokelat dan bubuk kakao', 'Alergen: mengandung gluten (gandum), telur, susu, dan lesitin kedelai'],
                $this->nutrition('1 buah (±75 g)', '±230–260 kkal', '±34 g', '±6 g', '±8 g'),
                $storage,
                $shelfLife,
                $serving,
            ),
            'roti-manis-coklat-kacang' => $this->entry(
                'Roti manis lembut dengan isian pasta cokelat manis dan cacahan kacang tanah panggang yang gurih renyah.',
                [...$dough, 'Pasta cokelat', 'Kacang tanah sangrai cincang', 'Alergen: mengandung gluten (gandum), telur, susu, kedelai, dan kacang tanah'],
                $this->nutrition('1 buah (±75 g)', '±245–275 kkal', '±33 g', '±7 g', '±10 g'),
                $storage,
                $shelfLife,
                $serving,
            ),
            'roti-manis-piscok' => $this->entry(
                'Roti manis lembut berisi potongan pisang manis dan cokelat lumer yang berpadu harmonis.',
                [...$dough, 'Buah pisang matang', 'Pasta/mesis cokelat', 'Alergen: mengandung gluten (gandum), telur, susu, dan lesitin kedelai'],
                $this->nutrition('1 buah (±80 g)', '±235–265 kkal', '±36 g', '±6 g', '±8 g'),
                $storage,
                '2 hari suhu ruang atau 3 hari di kulkas',
                'Nikmati langsung atau hangatkan sebentar sebelum disajikan.',
            ),
        ];
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function cakeAndRollProducts(): array
    {
        $cakeBase = ['Telur ayam segar', 'Tepung terigu protein rendah/sedang', 'Mentega dan margarin', 'Gula pasir dan susu bubuk'];
        $cakeStorage = 'Simpan dalam wadah tertutup rapat di suhu ruang sejuk. Simpan di kulkas untuk menjaga kesegaran lebih lama.';
        $cakeShelfLife = '3–4 hari suhu ruang atau 5–7 hari di kulkas';
        $rollStorage = 'Simpan di wadah tertutup pada suhu ruang sejuk, atau di dalam kulkas agar lapisan selai dan bolu tetap segar.';
        $rollShelfLife = '2–3 hari suhu ruang atau 4–5 hari di kulkas';

        return [
            'marmer-jadul-besar' => $this->entry(
                'Bolu marmer panggang resep klasik ukuran Besar dengan motif pusaran cokelat-vanila yang harum mentega dan tekstur padat lembut.',
                [...$cakeBase, 'Bubuk kakao dan pasta cokelat', 'Alergen: mengandung gluten (gandum), telur, dan susu'],
                $this->nutrition('1 potong (±60 g)', '±210–240 kkal', '±25 g', '±4 g', '±11 g'),
                $cakeStorage,
                $cakeShelfLife,
                'Potong sesuai selera untuk sajian keluarga, arisan, atau hantaran bersama teh dan kopi.',
            ),
            'marmer-jadul-kecil' => $this->entry(
                'Bolu marmer panggang resep klasik ukuran Kecil yang praktis, tetap lembut dengan aroma mentega dan motif cokelat-vanila.',
                [...$cakeBase, 'Bubuk kakao dan pasta cokelat', 'Alergen: mengandung gluten (gandum), telur, dan susu'],
                $this->nutrition('1 potong (±55 g)', '±195–225 kkal', '±23 g', '±4 g', '±10 g'),
                $cakeStorage,
                $cakeShelfLife,
                'Cocok untuk camilan harian di rumah atau suguhan tamu dalam porsi pas.',
            ),
            'bolu-kopi-besar' => $this->entry(
                'Bolu panggang aroma kopi ukuran Besar yang wangi, lembut, dan memiliki rasa kopi manis gurih yang tidak pahit.',
                [...$cakeBase, 'Ekstrak kopi sangrai', 'Alergen: mengandung gluten (gandum), telur, dan susu'],
                $this->nutrition('1 potong (±60 g)', '±205–235 kkal', '±26 g', '±4 g', '±10 g'),
                $cakeStorage,
                $cakeShelfLife,
                'Pas dinikmati bersama kopi susu atau teh tawar hangat di sore hari.',
            ),
            'bolu-kopi-kecil' => $this->entry(
                'Bolu panggang aroma kopi ukuran Kecil dengan tekstur empuk dan keharuman kopi klasik di setiap irisan.',
                [...$cakeBase, 'Ekstrak kopi sangrai', 'Alergen: mengandung gluten (gandum), telur, dan susu'],
                $this->nutrition('1 potong (±55 g)', '±190–220 kkal', '±24 g', '±4 g', '±9 g'),
                $cakeStorage,
                $cakeShelfLife,
                'Iris sesuai selera dan nikmati pada suhu ruang.',
            ),
            'bolu-pandan-almond-besar' => $this->entry(
                'Bolu pandan panggang ukuran Besar beraroma daun pandan harum dengan tekstur lembut serta taburan irisan kacang almond renyah di atasnya.',
                [...$cakeBase, 'Ekstrak pandan', 'Irisan kacang almond panggang', 'Alergen: mengandung gluten (gandum), telur, susu, dan kacang pohon (almond)'],
                $this->nutrition('1 potong (±60 g)', '±215–245 kkal', '±25 g', '±5 g', '±11 g'),
                $cakeStorage,
                $cakeShelfLife,
                'Sajikan per irisan pada suhu ruang agar taburan almond tetap renyah dan aroma pandan terasa kuat.',
            ),
            'bolu-pandan-almond-kecil' => $this->entry(
                'Bolu pandan panggang ukuran Kecil yang lembut dan wangi pandan dengan taburan irisan kacang almond panggang.',
                [...$cakeBase, 'Ekstrak pandan', 'Irisan kacang almond panggang', 'Alergen: mengandung gluten (gandum), telur, susu, dan kacang pohon (almond)'],
                $this->nutrition('1 potong (±55 g)', '±200–230 kkal', '±23 g', '±4 g', '±10 g'),
                $cakeStorage,
                $cakeShelfLife,
                'Nikmati langsung sebagai teman teh hangat atau camilan keluarga.',
            ),
            'bolu-keju-almond-besar' => $this->entry(
                'Bolu panggang keju ukuran Besar dengan paduan gurih keju cheddar parut dan renyahnya irisan almond panggang.',
                [...$cakeBase, 'Keju cheddar parut', 'Irisan kacang almond panggang', 'Alergen: mengandung gluten (gandum), telur, susu, dan kacang pohon (almond)'],
                $this->nutrition('1 potong (±60 g)', '±220–250 kkal', '±24 g', '±5 g', '±12 g'),
                $cakeStorage,
                $cakeShelfLife,
                'Potong sesuai selera; ideal sebagai hantaran atau sajian berkumpul bersama keluarga.',
            ),
            'bolu-keju-almond-kecil' => $this->entry(
                'Bolu panggang keju ukuran Kecil dengan perpaduan rasa keju gurih dan topping irisan almond panggang yang renyah.',
                [...$cakeBase, 'Keju cheddar parut', 'Irisan kacang almond panggang', 'Alergen: mengandung gluten (gandum), telur, susu, dan kacang pohon (almond)'],
                $this->nutrition('1 potong (±55 g)', '±205–235 kkal', '±22 g', '±5 g', '±11 g'),
                $cakeStorage,
                $cakeShelfLife,
                'Nikmati pada suhu ruang bersama minuman hangat favorit.',
            ),
            'bolu-pisang-besar' => $this->entry(
                'Bolu pisang panggang ukuran Besar bertekstur moist dan lembut, dibuat dari pisang matang pilihan dengan aroma manis alami.',
                [...$cakeBase, 'Buah pisang matang lumat', 'Alergen: mengandung gluten (gandum), telur, dan susu'],
                $this->nutrition('1 potong (±65 g)', '±200–230 kkal', '±28 g', '±4 g', '±9 g'),
                $cakeStorage,
                '3 hari suhu ruang atau 5 hari di kulkas',
                'Enak disantap langsung pada suhu ruang atau sedikit hangat bersama teh dan kopi.',
            ),
            'bolu-pisang-kecil' => $this->entry(
                'Bolu pisang panggang ukuran Kecil yang moist, harum pisang matang, dan manis pas untuk porsi santai.',
                [...$cakeBase, 'Buah pisang matang lumat', 'Alergen: mengandung gluten (gandum), telur, dan susu'],
                $this->nutrition('1 potong (±55 g)', '±180–210 kkal', '±25 g', '±3 g', '±8 g'),
                $cakeStorage,
                '3 hari suhu ruang atau 5 hari di kulkas',
                'Iris sesuai selera untuk camilan pagi atau sore.',
            ),
            'bolu-gulung-coklat-besar' => $this->entry(
                'Bolu gulung lembut ukuran Besar dengan olesan krim/selai cokelat manis pekat yang digulung rapi.',
                [...$cakeBase, 'Pasta/krim cokelat dan bubuk kakao', 'Alergen: mengandung gluten (gandum), telur, susu, dan lesitin kedelai'],
                $this->nutrition('1 iris (±55 g)', '±185–215 kkal', '±25 g', '±4 g', '±8 g'),
                $rollStorage,
                $rollShelfLife,
                'Potong menggunakan pisau tajam yang bersih agar gulungan tetap rapi; nikmati dingin atau suhu ruang.',
            ),
            'bolu-gulung-coklat-kecil' => $this->entry(
                'Bolu gulung lembut ukuran Kecil dengan isian cokelat manis yang pas untuk camilan atau bingkisan.',
                [...$cakeBase, 'Pasta/krim cokelat dan bubuk kakao', 'Alergen: mengandung gluten (gandum), telur, susu, dan lesitin kedelai'],
                $this->nutrition('1 iris (±50 g)', '±170–200 kkal', '±23 g', '±3 g', '±7 g'),
                $rollStorage,
                $rollShelfLife,
                'Sajikan per irisan bersama susu, teh, atau kopi.',
            ),
            'bolu-gulung-nanas-besar' => $this->entry(
                'Bolu gulung lembut ukuran Besar dengan isian selai nanas klasik yang harum, manis, dan sedikit segar.',
                [...$cakeBase, 'Selai buah nanas', 'Alergen: mengandung gluten (gandum), telur, dan susu'],
                $this->nutrition('1 iris (±55 g)', '±175–205 kkal', '±26 g', '±3 g', '±6 g'),
                $rollStorage,
                $rollShelfLife,
                'Potong per irisan dan sajikan bersama teh hangat tawar.',
            ),
            'bolu-gulung-nanas-kecil' => $this->entry(
                'Bolu gulung empuk ukuran Kecil berisi selai nanas manis segar dalam ukuran praktis.',
                [...$cakeBase, 'Selai buah nanas', 'Alergen: mengandung gluten (gandum), telur, dan susu'],
                $this->nutrition('1 iris (±50 g)', '±160–190 kkal', '±24 g', '±3 g', '±6 g'),
                $rollStorage,
                $rollShelfLife,
                'Nikmati per irisan pada suhu ruang atau dalam kondisi sejuk.',
            ),
        ];
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function coffeeProducts(): array
    {
        $storage = 'Wajib disimpan di dalam kulkas (suhu 2–4°C) dalam keadaan botol tertutup rapat. Hindari suhu ruang terlalu lama.';
        $shelfLife = '3–4 hari di dalam kulkas (2–4°C)';
        $serving = 'Kocok botol perlahan sebelum dituang, lalu sajikan dingin atau tambahkan es batu secukupnya.';

        return [
            'kopi-oentoenk-aren-1-lt' => $this->entry(
                'Kopi susu gula aren kemasan botol besar 1 Liter (1 LT) dengan perpaduan espresso seimbang, susu segar creamy, dan manis legit gula aren alami.',
                ['Ekstrak kopi espresso pilihan', 'Susu segar UHT', 'Gula aren cair alami', 'Air mineral', 'Alergen: mengandung susu (produk olahan susu)'],
                $this->nutrition('1 gelas saji (±250 ml)', '±150–180 kkal', '±22 g', '±4 g', '±5 g'),
                $storage,
                $shelfLife,
                'Kocok botol 1 LT sebelum dituang ke gelas berisi es batu; ideal untuk stok kulkas atau dinikmati bersama keluarga.',
            ),
            'kopi-oentoenk-aren-250ml' => $this->entry(
                'Kopi susu gula aren kemasan botol praktis 250 ML untuk satu porsi, memadukan espresso harum, susu creamy, dan gula aren legit.',
                ['Ekstrak kopi espresso pilihan', 'Susu segar UHT', 'Gula aren cair alami', 'Air mineral', 'Alergen: mengandung susu (produk olahan susu)'],
                $this->nutrition('1 botol (250 ml)', '±150–180 kkal', '±22 g', '±4 g', '±5 g'),
                $storage,
                $shelfLife,
                $serving,
            ),
            'kopi-oentoenk-caramel-latte-1-lt' => $this->entry(
                'Kopi susu caramel latte kemasan botol besar 1 Liter (1 LT) dengan rasa kopi lembut, susu creamy, dan sirup karamel manis harum.',
                ['Ekstrak kopi espresso pilihan', 'Susu segar UHT', 'Sirup karamel', 'Air mineral', 'Alergen: mengandung susu (produk olahan susu)'],
                $this->nutrition('1 gelas saji (±250 ml)', '±160–190 kkal', '±24 g', '±4 g', '±5 g'),
                $storage,
                $shelfLife,
                'Kocok botol 1 LT sebelum dituang dan sajikan dingin dengan es batu untuk rasa caramel latte terbaik.',
            ),
            'kopi-oentoenk-caramel-latte-250ml' => $this->entry(
                'Kopi susu caramel latte kemasan botol 250 ML siap minum dengan perpaduan espresso, susu lembut, dan sentuhan manis karamel.',
                ['Ekstrak kopi espresso pilihan', 'Susu segar UHT', 'Sirup karamel', 'Air mineral', 'Alergen: mengandung susu (produk olahan susu)'],
                $this->nutrition('1 botol (250 ml)', '±160–190 kkal', '±24 g', '±4 g', '±5 g'),
                $storage,
                $shelfLife,
                $serving,
            ),
            'kopi-oentoenk-butterscoth-1-lt' => $this->entry(
                'Kopi susu rasa butterscotch kemasan botol besar 1 Liter (1 LT) yang creamy dengan aroma mentega karamel khas butterscotch.',
                ['Ekstrak kopi espresso pilihan', 'Susu segar UHT', 'Sirup rasa butterscotch', 'Air mineral', 'Alergen: mengandung susu (produk olahan susu)'],
                $this->nutrition('1 gelas saji (±250 ml)', '±165–195 kkal', '±24 g', '±4 g', '±6 g'),
                $storage,
                $shelfLife,
                'Kocok botol 1 LT sebelum disajikan dan nikmati dingin bersama es batu atau camilan roti.',
            ),
            'kopi-oentoenk-butterscoth-250ml' => $this->entry(
                'Kopi susu rasa butterscotch kemasan botol 250 ML siap minum dengan karakter rasa manis gurih karamel mentega yang lembut.',
                ['Ekstrak kopi espresso pilihan', 'Susu segar UHT', 'Sirup rasa butterscotch', 'Air mineral', 'Alergen: mengandung susu (produk olahan susu)'],
                $this->nutrition('1 botol (250 ml)', '±165–195 kkal', '±24 g', '±4 g', '±6 g'),
                $storage,
                $shelfLife,
                $serving,
            ),
        ];
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function brownieProducts(): array
    {
        $base = ['Dark compound/couverture chocolate', 'Mentega', 'Telur ayam', 'Gula pasir', 'Tepung terigu dan bubuk kakao'];
        $storage = 'Simpan dalam wadah kedap udara di suhu ruang sejuk. Dapat disimpan di kulkas untuk tekstur lebih padat dan chewy.';

        return [
            'browkat-20x20' => $this->entry(
                'Fudgy brownies panggang ukuran loyang 20x20 cm dengan permukaan shiny crust renyah, bagian dalam cokelat padat lembut (fudgy), dan potongan siap berbagi.',
                [...$base, 'Alergen: mengandung gluten (gandum), telur, susu, dan lesitin kedelai'],
                $this->nutrition('1 potong (±50 g)', '±210–240 kkal', '±24 g', '±3 g', '±12 g'),
                $storage,
                '4–5 hari suhu ruang atau hingga 7 hari di kulkas',
                'Nikmati pada suhu ruang untuk sensasi fudgy lembut, atau dinginkan sebentar di kulkas agar lebih chewy.',
            ),
            'brownies-bites' => $this->entry(
                'Fudgy brownies panggang dalam potongan kecil (bite-sized) yang praktis sekali hap, kaya rasa dark chocolate dengan tekstur padat lembap.',
                [...$base, 'Alergen: mengandung gluten (gandum), telur, susu, dan lesitin kedelai'],
                $this->nutrition('1 porsi (±40 g)', '±170–195 kkal', '±19 g', '±3 g', '±10 g'),
                $storage,
                '4–5 hari suhu ruang atau hingga 7 hari di kulkas',
                'Cocok sebagai camilan praktis kapan saja, nikmati langsung atau bersama kopi susu dingin.',
            ),
        ];
    }

    /**
     * @param  list<string>  $composition
     * @param  array<string, string>  $nutrition
     * @return array<string, mixed>
     */
    private function entry(
        string $description,
        array $composition,
        array $nutrition,
        string $storage,
        string $shelfLife,
        string $servingSuggestion,
    ): array {
        return [
            'description' => $description,
            'composition' => $composition,
            'nutrition' => $nutrition,
            'storage' => $storage,
            'shelf_life' => $shelfLife,
            'serving_suggestion' => $servingSuggestion,
        ];
    }

    /**
     * @return array<string, string>
     */
    private function nutrition(
        string $servingSize,
        string $energy,
        string $carbs,
        string $protein,
        string $fat,
    ): array {
        return [
            'Takaran saji' => $servingSize,
            'Estimasi energi' => $energy,
            'Karbohidrat' => $carbs,
            'Protein' => $protein,
            'Lemak' => $fat,
            'Catatan' => 'Estimasi gizi umum per porsi',
        ];
    }
}
