<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Nouveau diplôme — Scanner CIN') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">
            <x-flash />

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                <p class="text-sm text-gray-600 mb-6">
                    Placez votre Carte d'Identité Nationale (ancienne/nouvelle) ou Passeport
                    pour qu'elle remplisse tout le cadre. La capture se fait automatiquement.
                </p>

                <form method="POST" action="{{ route('cin.store') }}" enctype="multipart/form-data"
                    x-data="cinScanner()" @submit.prevent="submitForm()">
                    @csrf

                    <input type="file" name="cin_image" accept="image/*" class="hidden" x-ref="file">
                    
                    <!-- Inputs cachés pour les zones OCR (Zonal OCR) -->
                    <input type="file" name="cin_firstname" accept="image/*" class="hidden" x-ref="fileFirstname">
                    <input type="file" name="cin_lastname" accept="image/*" class="hidden" x-ref="fileLastname">
                    <input type="file" name="cin_birthdate" accept="image/*" class="hidden" x-ref="fileBirthdate">
                    <input type="file" name="cin_birthplace" accept="image/*" class="hidden" x-ref="fileBirthplace">

                    <!-- Scanner Container : le conteneur EST le cadre carte (ratio ID-1 ou passeport) -->
                    <div class="relative mx-auto bg-black rounded-lg overflow-hidden"
                        :style="containerStyle"
                        x-show="!capturedImage">

                        <video id="scanner-view" autoplay playsinline muted
                            class="absolute inset-0 w-full h-full object-cover"
                            x-show="cameraActive"></video>

                        <!-- Lignes d'alignement dynamiques : suivent les contours détectés du document -->
                        <svg class="absolute inset-0 w-full h-full pointer-events-none"
                            x-show="cameraActive"
                            :viewBox="`0 0 ${displayWidth} ${displayHeight}`"
                            preserveAspectRatio="none">

                            <!-- Zones OCR fixes (Zonal OCR) : rectangles translucides pour les 4 zones ciblées -->
                            <template x-for="zone in ocrZonesDisplay" :key="zone.key">
                                <rect :x="zone.x" :y="zone.y" :width="zone.w" :height="zone.h"
                                    fill="rgba(99, 102, 241, 0.12)"
                                    stroke="rgba(99, 102, 241, 0.7)"
                                    stroke-width="1.5"
                                    stroke-dasharray="4,3" />
                                <text :x="zone.x" :y="zone.y - 3"
                                    fill="rgba(99, 102, 241, 0.9)"
                                    font-size="9"
                                    font-family="sans-serif"
                                    font-weight="500">
                                    <tspan x-text="zone.label"></tspan>
                                </text>
                            </template>

                            <!-- Sous-cadres de détection de texte en temps réel : montre que l'app
                                 "lit" activement les zones denses (nom, prénom, MRZ...) -->
                            <template x-for="zone in textZones" :key="zone.key">
                                <rect :x="zone.x" :y="zone.y" :width="zone.w" :height="zone.h"
                                    :fill="zone.color" fill-opacity="0.22"
                                    :stroke="zone.color" stroke-width="1" stroke-opacity="0.55" />
                            </template>

                            <!-- Contour du document détecté -->
                            <polygon x-show="contourDetected" :points="contourPointsString"
                                fill="none" stroke="#34d399" stroke-width="2" stroke-dasharray="6,4" />

                            <!-- Lignes de champs, positionnées en % du contour détecté et donc en mouvement avec lui -->
                            <template x-if="contourDetected">
                                <template x-for="field in fieldLines" :key="field.key">
                                    <g>
                                        <line :x1="field.x1" :y1="field.y" :x2="field.x2" :y2="field.y"
                                            stroke="#fbbf24" stroke-width="1.5" stroke-dasharray="3,3" />
                                        <text :x="field.x1" :y="field.y - 4"
                                            fill="#fbbf24" font-size="10" font-family="sans-serif">
                                            <tspan x="0" dx="0" dy="0" x-text="field.label"></tspan>
                                        </text>
                                    </g>
                                </template>
                            </template>
                        </svg>

                        <!-- Flash effect -->
                        <div class="absolute inset-0 bg-white pointer-events-none transition-opacity duration-150"
                            :class="flashActive ? 'opacity-100' : 'opacity-0'"></div>

                        <!-- Feedback léger, discret, en bas du cadre -->
                        <template x-if="cameraActive">
                            <div class="absolute bottom-2 left-1/2 transform -translate-x-1/2 flex flex-col items-center gap-1">
                                <template x-if="isTooDark">
                                    <div class="bg-yellow-600/90 text-white text-xs px-3 py-1 rounded-full">
                                        Ajoutez de la lumière
                                    </div>
                                </template>
                                <template x-if="!isTooDark && isBlurry">
                                    <div class="bg-orange-600/90 text-white text-xs px-3 py-1 rounded-full">
                                        Image floue - tenez stable
                                    </div>
                                </template>
                                <template x-if="!isTooDark && !isBlurry && isMoving">
                                    <div class="bg-black/60 text-white text-xs px-3 py-1 rounded-full">
                                        Stabilisation...
                                    </div>
                                </template>
                                <template x-if="!isTooDark && !isBlurry && !isMoving">
                                    <div class="bg-green-600/90 text-white text-xs px-3 py-1 rounded-full">
                                        Capture imminente...
                                    </div>
                                </template>
                            </div>
                        </template>

                        <!-- Initial / Error state, à l'intérieur du même cadre -->
                        <template x-if="!cameraActive">
                            <div class="absolute inset-0 flex items-center justify-center cursor-pointer hover:bg-white/5 transition"
                                @click="startCamera()" role="button">
                                <template x-if="!cameraError">
                                    <div class="text-center px-4">
                                        <svg class="mx-auto h-12 w-12 text-gray-300" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M15 13a3 3 0 11-6 0 3 3 0 016 0z" />
                                        </svg>
                                        <p class="mt-3 text-sm font-medium text-gray-200">Démarrer le scanner</p>
                                    </div>
                                </template>
                                <template x-if="cameraError">
                                    <div class="text-center px-4">
                                        <svg class="mx-auto h-12 w-12 text-red-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                                        </svg>
                                        <p class="mt-3 text-sm font-medium text-red-300" x-text="cameraError"></p>
                                        <button type="button" @click.stop="startCamera()"
                                            class="mt-3 px-3 py-1.5 bg-indigo-600 text-white text-xs font-medium rounded-md hover:bg-indigo-700">
                                            Réessayer
                                        </button>
                                    </div>
                                </template>
                            </div>
                        </template>
                    </div>

                    <!-- Captured Image Preview : même cadre, même ratio -->
                    <template x-if="capturedImage">
                        <div class="relative mx-auto bg-gray-100 rounded-lg overflow-hidden" :style="containerStyle">
                            <img :src="capturedImage" alt="Image capturée"
                                class="absolute inset-0 w-full h-full object-cover">
                            <div class="absolute top-2 right-2 bg-green-500 text-white text-xs px-2 py-1 rounded-full">
                                ✓ Capturée
                            </div>
                        </div>
                    </template>

                    <!-- Control Buttons -->
                    <div class="mt-6 flex flex-col sm:flex-row items-center justify-between gap-4">
                        <div class="flex items-center gap-3">
                            <template x-if="cameraActive && !capturedImage">
                                <button type="button" @click="toggleCamera()"
                                    class="p-3 bg-gray-700 text-white rounded-full hover:bg-gray-800 transition"
                                    title="Changer de caméra">
                                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                                    </svg>
                                </button>
                            </template>

                            <template x-if="cameraActive && !capturedImage">
                                <button type="button" @click="captureManual()"
                                    class="px-5 py-3 bg-indigo-600 text-white text-sm font-medium rounded-lg hover:bg-indigo-700 transition">
                                    Capturer maintenant
                                </button>
                            </template>

                            <template x-if="capturedImage">
                                <button type="button" @click="retakePhoto()"
                                    class="px-5 py-3 bg-gray-600 text-white text-sm font-medium rounded-lg hover:bg-gray-700 transition">
                                    Recommencer
                                </button>
                            </template>
                        </div>

                        <button type="submit"
                            class="inline-flex items-center px-6 py-3 bg-indigo-600 text-white text-sm font-semibold rounded-md hover:bg-indigo-700 disabled:opacity-50 transition"
                            :disabled="loading || !capturedImage || !fileReady">
                            <svg x-show="loading" class="animate-spin -ml-1 mr-2 h-4 w-4 text-white" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                            </svg>
                            <span x-text="loading ? 'Analyse OCR en cours…' : 'Valider et analyser'"></span>
                        </button>
                    </div>

                    <!-- Document Type Selector -->
                    <div class="mt-6 flex items-center justify-center gap-4">
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="radio" value="cin" x-model="documentType" @change="updateContainer()"
                                class="w-4 h-4 text-indigo-600">
                            <span class="text-sm text-gray-700">CIN (Carte)</span>
                        </label>
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="radio" value="passport" x-model="documentType" @change="updateContainer()"
                                class="w-4 h-4 text-indigo-600">
                            <span class="text-sm text-gray-700">Passeport</span>
                        </label>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <canvas id="processing-canvas" class="hidden"></canvas>

    <script>
    function cinScanner() {
        return {
            cameraActive: false,
            cameraError: null,
            capturedImage: null,
            capturedBlob: null,
            loading: false,
            fileReady: false,
            documentType: 'cin',
            facingMode: 'environment',
            stream: null,
            detectionInterval: null,
            flashActive: false,

            // Feedback qualité image
            isTooDark: false,
            isMoving: false,
            isBlurry: false,
            previousImageData: null,
            stableFrameCount: 0,
            requiredStableFrames: 6, // 5-6 frames consécutives requises (cadre stable + texte détecté)
            movementThreshold: 22,   // niveau moyen : tolère les micro-tremblements naturels de la main
            blurThreshold: 22,       // niveau moyen : variance de Laplacien — assez permissif pour absorber
                                      // le flou de bougé léger inévitable en main levée, tout en filtrant
                                      // le flou franc (mise au point ratée, mouvement brusque)
            captureBlurThreshold: 18, // re-vérification juste avant capture, légèrement plus tolérant encore

            // --- Détection de zones de texte (sous-cadres) en temps réel ---
            // Repère les bandes de pixels à forte densité de variations locales (texture "texte")
            // à l'intérieur du grand cadre, sans dépendre du contour du document.
            textZones: [],           // sous-rectangles détectés, en coordonnées d'affichage (px)
            textZonesDetected: false,// au moins une zone de texte plausible détectée sur la frame courante
            textDetectionThreshold: 14, // densité min. de variations locales pour qu'une bande soit "texte"
            combinedStableFrameCount: 0, // compteur dédié : cadre stable ET texte détecté simultanément

            // --- Zonal OCR : Zones fixes pour extraction ciblée (CIN marocaine) ---
            // Coordonnées relatives (%) au cadre ID-1 CIN pour isoler les données essentielles
            ocrZones: {
                firstname: { x: 0.35, y: 0.30, w: 0.50, h: 0.10, label: 'Prénom' },
                lastname:  { x: 0.35, y: 0.42, w: 0.50, h: 0.10, label: 'Nom' },
                birthdate: { x: 0.35, y: 0.55, w: 0.45, h: 0.08, label: 'Date de naissance' },
                birthplace: { x: 0.35, y: 0.65, w: 0.45, h: 0.08, label: 'Lieu de naissance' },
            },
            // Stockage des images découpées (blobs) pour chaque zone
            zoneImages: {
                firstname: null,
                lastname: null,
                birthdate: null,
                birthplace: null,
            },
            // Coordonnées d'affichage (px) pour le rendu SVG des zones OCR
            ocrZonesDisplay: [],

            // Détection de contours et lignes de champs dynamiques
            contourDetected: false,
            contourPoints: [], // [{x,y}, {x,y}, {x,y}, {x,y}] coins du document détecté
            contourPointsString: '',
            fieldLines: [],
            displayWidth: 640,
            displayHeight: 400,
            // Positions relatives (0-1) des champs à l'intérieur du contour détecté.
            // Couvrent zone compatible ancienne/nouvelle CIN (zone texte généralement
            // dans la moitié droite/basse de la carte, sous/à côté de la photo).
            fieldTemplate: [
                { key: 'nom', label: 'Nom', yRatio: 0.38, x1Ratio: 0.40, x2Ratio: 0.95 },
                { key: 'prenom', label: 'Prénom', yRatio: 0.52, x1Ratio: 0.40, x2Ratio: 0.95 },
                { key: 'naissance', label: 'Date de naissance', yRatio: 0.66, x1Ratio: 0.40, x2Ratio: 0.95 },
                { key: 'numero', label: 'N° CIN', yRatio: 0.88, x1Ratio: 0.05, x2Ratio: 0.55 },
            ],

            containerStyle: '',

            init() {
                this.updateContainer();
                this.updateOcrZonesDisplay();
            },

            updateContainer() {
                const isPassport = this.documentType === 'passport';
                const ratio = isPassport ? 1.42 : 1.586;
                this.containerStyle = `
                    width: 100%;
                    max-width: 520px;
                    aspect-ratio: ${ratio};
                `;
                this.updateOcrZonesDisplay();
            },

            // Convertit les zones OCR relatives (%) en coordonnées d'affichage (px)
            updateOcrZonesDisplay() {
                const W = this.displayWidth;
                const H = this.displayHeight;
                this.ocrZonesDisplay = Object.entries(this.ocrZones).map(([key, zone]) => ({
                    key,
                    x: zone.x * W,
                    y: zone.y * H,
                    w: zone.w * W,
                    h: zone.h * H,
                    label: zone.label,
                }));
            },

            async startCamera() {
                this.cameraError = null;
                try {
                    const constraints = {
                        video: {
                            facingMode: this.facingMode,
                            width: { ideal: 1920 },
                            height: { ideal: 1080 }
                        }
                    };
                    this.stream = await navigator.mediaDevices.getUserMedia(constraints);
                    const videoElement = document.getElementById('scanner-view');
                    if (videoElement) {
                        videoElement.srcObject = this.stream;
                        await videoElement.play().catch(() => {});
                    } else {
                        throw new Error('Élément vidéo non trouvé dans le DOM');
                    }
                    this.cameraActive = true;

                    // Synchronise le viewBox SVG avec la taille réelle affichée du conteneur
                    this.$nextTick(() => {
                        const container = videoElement.parentElement;
                        if (container) {
                            this.displayWidth = container.clientWidth || 640;
                            this.displayHeight = container.clientHeight || 400;
                        }
                    });

                    this.startAutoDetection();
                } catch (error) {
                    console.error('Camera error:', error);
                    this.cameraActive = false;
                    if (error.name === 'NotAllowedError' || error.name === 'PermissionDeniedError') {
                        this.cameraError = "Accès caméra refusé. Veuillez autoriser l'accès à la caméra.";
                    } else {
                        this.cameraError = 'Impossible d\'accéder à la caméra: ' + error.message;
                    }
                }
            },

            stopCamera() {
                if (this.stream) {
                    this.stream.getTracks().forEach(track => track.stop());
                    this.stream = null;
                }
                if (this.detectionInterval) {
                    clearInterval(this.detectionInterval);
                    this.detectionInterval = null;
                }
                this.cameraActive = false;
                this.stableFrameCount = 0;
                this.combinedStableFrameCount = 0;
                this.previousImageData = null;
                this.isTooDark = false;
                this.isMoving = false;
                this.isBlurry = false;
                this.contourDetected = false;
                this.textZonesDetected = false;
                this.textZones = [];
                this.zoneImages = { firstname: null, lastname: null, birthdate: null, birthplace: null };
            },

            toggleCamera() {
                this.facingMode = this.facingMode === 'environment' ? 'user' : 'environment';
                this.stopCamera();
                this.startCamera();
            },

            // Calcule la variance de Laplacien (netteté) sur un tableau de niveaux de gris W x H.
            // Réutilisée par checkFrame() ET par la revérification juste avant capture.
            computeLaplacianVariance(gray, W, H) {
                let lapSum = 0, lapSumSq = 0, lapCount = 0;
                for (let y = 1; y < H - 1; y++) {
                    for (let x = 1; x < W - 1; x++) {
                        const idx = y * W + x;
                        const lap =
                            gray[idx - W] + gray[idx + W] + gray[idx - 1] + gray[idx + 1]
                            - 4 * gray[idx];
                        lapSum += lap;
                        lapSumSq += lap * lap;
                        lapCount++;
                    }
                }
                const lapMean = lapSum / lapCount;
                return (lapSumSq / lapCount) - (lapMean * lapMean);
            },

            // Détecte les zones à forte densité de texte à l'intérieur du grand cadre.
            // Approche performante : on découpe la frame basse résolution (W x H, déjà
            // calculée par checkFrame) en grille de cellules, et pour chaque cellule on
            // compte les transitions de luminance locale (proxy rapide de "texture dense
            // type texte/MRZ" sans OCR ni détection de contours coûteuse).
            // Ne touche à AUCUNE dimension du grand cadre — purement une analyse interne.
            detectTextZones(gray, W, H) {
                const cols = 8;
                const rows = 10;
                const cellW = Math.floor(W / cols);
                const cellH = Math.floor(H / rows);
                const zones = [];
                let anyDetected = false;

                for (let row = 0; row < rows; row++) {
                    for (let col = 0; col < cols; col++) {
                        const startX = col * cellW;
                        const startY = row * cellH;
                        const endX = Math.min(startX + cellW, W - 1);
                        const endY = Math.min(startY + cellH, H - 1);

                        // Compte les transitions horizontales de luminance dans la cellule :
                        // du texte produit beaucoup d'alternances clair/sombre rapprochées,
                        // contrairement à un fond uni ou une photo (variations plus douces).
                        let transitions = 0;
                        let samples = 0;
                        for (let y = startY; y < endY; y += 1) {
                            let prev = gray[y * W + startX];
                            for (let x = startX + 1; x < endX; x += 1) {
                                const current = gray[y * W + x];
                                if (Math.abs(current - prev) > 20) {
                                    transitions++;
                                }
                                prev = current;
                                samples++;
                            }
                        }

                        const density = samples > 0 ? (transitions / samples) * 100 : 0;

                        if (density > this.textDetectionThreshold) {
                            anyDetected = true;
                            zones.push({
                                // Coordonnées normalisées (0-1), converties en px d'affichage
                                // au moment du rendu (renderTextZones), pas ici, pour rester léger.
                                nx: startX / W,
                                ny: startY / H,
                                nw: (endX - startX) / W,
                                nh: (endY - startY) / H,
                                density,
                            });
                        }
                    }
                }

                this.textZonesDetected = anyDetected;
                return zones;
            },

            // Convertit les zones normalisées en coordonnées d'affichage (px) pour le rendu SVG.
            // Appelée uniquement quand de nouvelles zones sont disponibles — pas de recalcul
            // redondant à chaque tick de rendu Alpine.
            renderTextZones(zones) {
                const W = this.displayWidth;
                const H = this.displayHeight;
                this.textZones = zones.map((z, i) => ({
                    key: 'tz-' + i,
                    x: z.nx * W,
                    y: z.ny * H,
                    w: z.nw * W,
                    h: z.nh * H,
                    // Bleu pour densité modérée, jaune pour densité forte (zone "chaude" type MRZ/numéro)
                    color: z.density > this.textDetectionThreshold * 1.8 ? '#fbbf24' : '#60a5fa',
                }));
            },

            startAutoDetection() {
                this.detectionInterval = setInterval(() => {
                    if (!this.cameraActive || this.capturedImage) return;
                    this.checkFrame();
                }, 200);
            },

            // Pipeline d'analyse par frame :
            // 1. Luminosité moyenne (trop sombre ?)
            // 2. Mouvement (diff avec frame précédente)
            // 3. Netteté via variance de Laplacien (flou ?)
            // 4. Détection de contours (document détecté + ses 4 coins approx.)
            checkFrame() {
                const video = document.getElementById('scanner-view');
                if (!video || video.readyState !== 4) return;

                const canvas = document.getElementById('processing-canvas');
                const ctx = canvas.getContext('2d', { willReadFrequently: true });
                const W = 160, H = 120;
                canvas.width = W;
                canvas.height = H;
                ctx.drawImage(video, 0, 0, W, H);

                const imageData = ctx.getImageData(0, 0, W, H);
                const data = imageData.data;
                const pixelCount = W * H;

                // Niveaux de gris (réutilisés pour luminosité, flou, contours)
                const gray = new Float32Array(pixelCount);
                let totalLum = 0;
                for (let i = 0, p = 0; i < data.length; i += 4, p++) {
                    const lum = 0.299 * data[i] + 0.587 * data[i + 1] + 0.114 * data[i + 2];
                    gray[p] = lum;
                    totalLum += lum;
                }
                const avgLum = totalLum / pixelCount;
                this.isTooDark = avgLum < 35;

                // --- Mouvement ---
                let moving = false;
                if (this.previousImageData) {
                    let totalDiff = 0;
                    for (let p = 0; p < pixelCount; p++) {
                        totalDiff += Math.abs(gray[p] - this.previousImageData[p]);
                    }
                    moving = (totalDiff / pixelCount) > this.movementThreshold;
                }
                this.isMoving = moving;
                this.previousImageData = gray;

                // --- Netteté : variance de Laplacien ---
                // Plus la variance est faible, plus l'image est floue (peu de hautes fréquences).
                const lapVariance = this.computeLaplacianVariance(gray, W, H);
                this.isBlurry = lapVariance < this.blurThreshold;

                // --- Détection de zones de texte (sous-cadres bleus/jaunes) ---
                // Réutilise le tableau "gray" déjà calculé ci-dessus : coût marginal négligeable,
                // pas de re-décodage d'image ni de second getImageData.
                const detectedZones = this.detectTextZones(gray, W, H);
                this.renderTextZones(detectedZones);

                // --- Détection de contours (document) ---
                // Gradient de Sobel simplifié pour repérer les bords forts, puis on cherche
                // le rectangle englobant des pixels de bord dans une zone centrale élargie
                // (compatible ancienne/nouvelle CIN, puisqu'on ne suppose pas un format précis,
                // juste "un objet rectangulaire à fort contraste occupe le centre du cadre").
                const edgeMask = new Uint8Array(pixelCount);
                let edgePixelCount = 0;
                for (let y = 1; y < H - 1; y++) {
                    for (let x = 1; x < W - 1; x++) {
                        const idx = y * W + x;
                        const gx = (gray[idx + 1] - gray[idx - 1]);
                        const gy = (gray[idx + W] - gray[idx - W]);
                        const mag = Math.sqrt(gx * gx + gy * gy);
                        if (mag > 35) {
                            edgeMask[idx] = 1;
                            edgePixelCount++;
                        }
                    }
                }

                if (edgePixelCount > 80) {
                    // Bounding box des pixels de bord, restreinte à une zone plausible
                    // (évite que du bruit en coin de frame fausse tout)
                    let minX = W, maxX = 0, minY = H, maxY = 0;
                    for (let y = 0; y < H; y++) {
                        for (let x = 0; x < W; x++) {
                            if (edgeMask[y * W + x]) {
                                if (x < minX) minX = x;
                                if (x > maxX) maxX = x;
                                if (y < minY) minY = y;
                                if (y > maxY) maxY = y;
                            }
                        }
                    }

                    const boxW = maxX - minX;
                    const boxH = maxY - minY;
                    const coverage = (boxW * boxH) / pixelCount;

                    // On ne valide le contour que s'il occupe une portion raisonnable du cadre
                    // (évite de "détecter" un contour sur un bruit minuscule ou toute la frame)
                    if (coverage > 0.15 && coverage < 0.98) {
                        this.contourDetected = true;

                        // Coins normalisés (0-1) pour positionner le polygone + les lignes de champs
                        const nx1 = minX / W, ny1 = minY / H;
                        const nx2 = maxX / W, ny2 = minY / H;
                        const nx3 = maxX / W, ny3 = maxY / H;
                        const nx4 = minX / W, ny4 = maxY / H;

                        this.contourPoints = [
                            { x: nx1, y: ny1 }, { x: nx2, y: ny2 },
                            { x: nx3, y: ny3 }, { x: nx4, y: ny4 },
                        ];

                        this.updateContourGraphics(nx1, ny1, nx3, ny3);
                    } else {
                        this.contourDetected = false;
                    }
                } else {
                    this.contourDetected = false;
                }

                // --- Décision d'auto-capture ---
                // Le grand cadre doit être net/stable/bien exposé ET des zones de texte
                // doivent être détectées simultanément (lecture active des données) pendant
                // 5-6 frames consécutives avant de déclencher captureAuto(). Le bouton
                // "Valider et analyser" reste désactivé (:disabled="!fileReady") tant que
                // cette combinaison n'est pas atteinte — fileReady n'est mis à true qu'à
                // l'issue d'une captureAuto() réussie, dans captureImage().
                const frameIsStable = !this.isTooDark && !this.isMoving && !this.isBlurry;

                if (frameIsStable && this.textZonesDetected) {
                    this.combinedStableFrameCount++;
                    if (this.combinedStableFrameCount >= this.requiredStableFrames) {
                        this.captureAuto();
                    }
                } else {
                    this.combinedStableFrameCount = 0;
                }

                // stableFrameCount conservé pour compat affichage ("Capture imminente...")
                this.stableFrameCount = frameIsStable ? this.stableFrameCount + 1 : 0;
            },

            // Recalcule les coordonnées d'affichage (en pixels du viewBox SVG) du polygone
            // de contour et des lignes de champs, à partir du rectangle détecté (normalisé 0-1).
            updateContourGraphics(nx1, ny1, nx3, ny3) {
                const W = this.displayWidth;
                const H = this.displayHeight;

                const left = nx1 * W;
                const top = ny1 * H;
                const right = nx3 * W;
                const bottom = ny3 * H;
                const boxW = right - left;
                const boxH = bottom - top;

                this.contourPointsString =
                    `${left},${top} ${right},${top} ${right},${bottom} ${left},${bottom}`;

                this.fieldLines = this.fieldTemplate.map(f => ({
                    key: f.key,
                    label: f.label,
                    y: top + f.yRatio * boxH,
                    x1: left + f.x1Ratio * boxW,
                    x2: left + f.x2Ratio * boxW,
                }));
            },

            captureAuto() {
                // Garde-fou anti-flou : revérifie la netteté EN DIRECT depuis la vidéo,
                // juste avant la capture réelle. Évite de capturer une image floue
                // si un micro-mouvement est survenu entre le dernier check et maintenant.
                if (this.isFrameSharpRightNow()) {
                    this.captureImage();
                    this.stopCamera();
                } else {
                    // Pas net : on annule cette tentative et on relance le compteur de stabilité
                    // au lieu de capturer une image dégradée.
                    this.stableFrameCount = 0;
                    this.isBlurry = true;
                }
            },

            // Revérification synchrone de la netteté, directement depuis le flux vidéo en direct
            // (pas depuis la dernière frame mise en cache par checkFrame).
            isFrameSharpRightNow() {
                const video = document.getElementById('scanner-view');
                if (!video || video.readyState !== 4) return false;

                const canvas = document.getElementById('processing-canvas');
                const ctx = canvas.getContext('2d', { willReadFrequently: true });
                const W = 160, H = 120;
                canvas.width = W;
                canvas.height = H;
                ctx.drawImage(video, 0, 0, W, H);

                const imageData = ctx.getImageData(0, 0, W, H);
                const data = imageData.data;
                const gray = new Float32Array(W * H);
                for (let i = 0, p = 0; i < data.length; i += 4, p++) {
                    gray[p] = 0.299 * data[i] + 0.587 * data[i + 1] + 0.114 * data[i + 2];
                }

                const variance = this.computeLaplacianVariance(gray, W, H);
                return variance >= this.captureBlurThreshold;
            },

            captureManual() {
                this.captureImage();
                this.stopCamera();
            },

            // Capture avec Zonal OCR : découpe l'image en 4 zones ciblées (Prénom, Nom, Date, Lieu)
            // au lieu d'une seule grande image. Chaque zone est stockée séparément.
            captureImage() {
                const video = document.getElementById('scanner-view');
                if (!video || video.readyState !== 4) return;

                // Repart d'un état propre : tant que les blobs ne sont pas prêts,
                // le bouton de soumission doit rester désactivé.
                this.fileReady = false;
                this.zoneImages = { firstname: null, lastname: null, birthdate: null, birthplace: null };

                this.flashActive = true;
                setTimeout(() => this.flashActive = false, 150);

                const videoWidth = video.videoWidth;
                const videoHeight = video.videoHeight;
                const videoRatio = videoWidth / videoHeight;

                const isPassport = this.documentType === 'passport';
                const targetRatio = isPassport ? 1.42 : 1.586;

                // Calcul de la zone source (crop central pour respecter le ratio)
                let srcWidth, srcHeight, srcX, srcY;
                if (videoRatio > targetRatio) {
                    srcHeight = videoHeight;
                    srcWidth = videoHeight * targetRatio;
                    srcX = (videoWidth - srcWidth) / 2;
                    srcY = 0;
                } else {
                    srcWidth = videoWidth;
                    srcHeight = videoWidth / targetRatio;
                    srcX = 0;
                    srcY = (videoHeight - srcHeight) / 2;
                }

                // Canvas principal pour l'image complète (preview)
                const mainCanvas = document.createElement('canvas');
                mainCanvas.width = srcWidth;
                mainCanvas.height = srcHeight;
                const mainCtx = mainCanvas.getContext('2d');
                mainCtx.drawImage(video, srcX, srcY, srcWidth, srcHeight, 0, 0, srcWidth, srcHeight);

                // Sauvegarde de l'image complète pour preview
                mainCanvas.toBlob((blob) => {
                    if (!blob) return;
                    this.capturedBlob = blob;
                    this.capturedImage = URL.createObjectURL(blob);

                    const file = new File([blob], 'cin_capture.jpg', { type: 'image/jpeg' });
                    const dataTransfer = new DataTransfer();
                    dataTransfer.items.add(file);
                    this.$refs.file.files = dataTransfer.files;
                }, 'image/jpeg', 0.95);

                // Découpage des 4 zones OCR (Zonal OCR)
                let zonesCropped = 0;
                const totalZones = 4;

                Object.entries(this.ocrZones).forEach(([zoneKey, zoneDef]) => {
                    const zoneX = Math.floor(zoneDef.x * srcWidth);
                    const zoneY = Math.floor(zoneDef.y * srcHeight);
                    const zoneW = Math.floor(zoneDef.w * srcWidth);
                    const zoneH = Math.floor(zoneDef.h * srcHeight);

                    const zoneCanvas = document.createElement('canvas');
                    zoneCanvas.width = zoneW;
                    zoneCanvas.height = zoneH;
                    const zoneCtx = zoneCanvas.getContext('2d');
                    zoneCtx.drawImage(mainCanvas, zoneX, zoneY, zoneW, zoneH, 0, 0, zoneW, zoneH);

                    zoneCanvas.toBlob((blob) => {
                        if (!blob) {
                            console.error(`Zone ${zoneKey}: blob creation failed`);
                            return;
                        }
                        this.zoneImages[zoneKey] = blob;
                        console.log(`Zone ${zoneKey}: blob created, size: ${blob.size}`);

                        // Injecter dans l'input caché correspondant
                        const file = new File([blob], `cin_${zoneKey}.jpg`, { type: 'image/jpeg' });
                        const dataTransfer = new DataTransfer();
                        dataTransfer.items.add(file);
                        
                        const refName = 'file' + zoneKey.charAt(0).toUpperCase() + zoneKey.slice(1);
                        console.log(`Zone ${zoneKey}: refName = ${refName}, ref exists = ${!!this.$refs[refName]}`);
                        
                        if (this.$refs[refName]) {
                            this.$refs[refName].files = dataTransfer.files;
                            console.log(`Zone ${zoneKey}: injected into input, files.length = ${this.$refs[refName].files.length}`);
                        } else {
                            console.error(`Zone ${zoneKey}: ref ${refName} not found`);
                        }

                        zonesCropped++;
                        console.log(`Zones cropped: ${zonesCropped}/${totalZones}`);
                        
                        // Tous les zones sont prêtes : activer le bouton
                        if (zonesCropped === totalZones) {
                            this.fileReady = true;
                            console.log('All zones ready, fileReady = true');
                        }
                    }, 'image/jpeg', 0.95);
                });
            },

            retakePhoto() {
                // Reset complet de l'état de capture ET de détection.
                // L'ancien code ne remettait à zéro que fileReady/capturedImage, ce qui
                // laissait stableFrameCount, isBlurry, isMoving, contourDetected etc.
                // dans un état incohérent au redémarrage de la caméra — d'où le bouton
                // "Valider et analyser" qui restait parfois désactivé après une 2e capture.
                this.capturedImage = null;
                this.capturedBlob = null;
                this.fileReady = false;
                this.stableFrameCount = 0;
                this.combinedStableFrameCount = 0;
                this.isBlurry = false;
                this.isMoving = false;
                this.isTooDark = false;
                this.contourDetected = false;
                this.textZonesDetected = false;
                this.textZones = [];
                this.previousImageData = null;
                
                // Reset zones OCR
                this.zoneImages = { firstname: null, lastname: null, birthdate: null, birthplace: null };

                // Vider un FileList généré via DataTransfer : .value = '' ne fonctionne pas
                // de façon fiable ici. On reconstruit un DataTransfer vide à la place.
                const emptyTransfer = new DataTransfer();
                this.$refs.file.files = emptyTransfer.files;
                
                // Vider les inputs cachés des zones OCR
                ['fileFirstname', 'fileLastname', 'fileBirthdate', 'fileBirthplace'].forEach(ref => {
                    if (this.$refs[ref]) {
                        this.$refs[ref].files = emptyTransfer.files;
                    }
                });

                this.startCamera();
            },

            submitForm() {
                if (!this.fileReady || !this.$refs.file || this.$refs.file.files.length === 0) {
                    alert('Image non prête, veuillez patienter.');
                    return;
                }
                this.loading = true;
                HTMLFormElement.prototype.submit.call(this.$el);
            },
        };
    }
    </script>
</x-app-layout>