<x-dynamic-component
    :component="$getFieldWrapperView()"
    :field="$field"
>
    <div x-data="{
            state: $wire.$entangle('{{ $getStatePath() }}'),
            cameraActive: false,
            photoCaptured: false,
            showFlash: false,
            isProcessing: false,
            stream: null,
            init() {
                if (this.state) this.photoCaptured = true;
            },
            async startCamera() {
                try {
                    this.stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'user' } });
                    this.$refs.video.srcObject = this.stream;
                    this.cameraActive = true;
                    this.photoCaptured = false;
                } catch (err) {
                    alert('Tidak dapat mengakses kamera. Pastikan browser memberikan izin atau gunakan tombol Pilih File.');
                }
            },
            async takePhoto() {
                if (!this.stream) return;
                
                // Flash animation
                this.showFlash = true;
                setTimeout(() => this.showFlash = false, 150);
                
                // Show processing indicator
                this.isProcessing = true;
                await new Promise(r => setTimeout(r, 400));
                
                const video = this.$refs.video;
                const canvas = this.$refs.canvas;
                canvas.width = video.videoWidth;
                canvas.height = video.videoHeight;
                canvas.getContext('2d').drawImage(video, 0, 0, canvas.width, canvas.height);
                this.state = canvas.toDataURL('image/jpeg', 0.8);
                $wire.set('{{ $getStatePath() }}', this.state); // Force sync
                
                this.stopCamera();
                this.photoCaptured = true;
                this.isProcessing = false;
            },
            handleFile(e) {
                const file = e.target.files[0];
                if (!file) return;
                const reader = new FileReader();
                reader.onload = (e) => {
                    this.state = e.target.result;
                    $wire.set('{{ $getStatePath() }}', this.state); // Force sync
                    this.photoCaptured = true;
                    this.cameraActive = false;
                };
                reader.readAsDataURL(file);
            },
            retakePhoto() {
                this.state = null;
                this.startCamera();
            },
            stopCamera() {
                if (this.stream) {
                    this.stream.getTracks().forEach(t => t.stop());
                    this.stream = null;
                }
                this.cameraActive = false;
            }
        }" 
        x-on:close.window="stopCamera()"
        class="w-full max-w-md mx-auto text-center space-y-4 mt-2">
        
        <!-- Video Feed (When taking photo) -->
        <div x-show="!photoCaptured && cameraActive" class="relative rounded-3xl overflow-hidden bg-black shadow-2xl aspect-square flex items-center justify-center border-4 border-primary-100 dark:border-primary-900 transition-all duration-300">
            <video x-ref="video" class="w-full h-full object-cover" autoplay playsinline></video>
            
            <!-- Scanline / Target UI -->
            <div class="absolute inset-0 pointer-events-none border-[12px] border-black/20 rounded-3xl"></div>
            <div class="absolute inset-0 pointer-events-none flex items-center justify-center">
                <div class="w-48 h-64 border-2 border-white/40 border-dashed rounded-[40px]"></div>
            </div>

            <!-- Flash Animation -->
            <div x-show="showFlash" x-transition.opacity.duration.150ms class="absolute inset-0 bg-white z-50"></div>
            
            <!-- Processing Indicator -->
            <div x-show="isProcessing" x-transition.opacity class="absolute inset-0 bg-black/60 z-40 flex flex-col items-center justify-center backdrop-blur-sm">
                <svg class="animate-spin h-12 w-12 text-white mb-3" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                </svg>
                <span class="text-white font-bold tracking-widest text-sm animate-pulse">MEMPROSES...</span>
            </div>

            <!-- Shutter Button -->
            <div x-show="!isProcessing && !showFlash" x-transition class="absolute bottom-6 left-0 right-0 flex justify-center z-30">
                <button type="button" @click.prevent="takePhoto" class="bg-white/90 backdrop-blur-sm text-primary-600 rounded-full w-20 h-20 flex items-center justify-center shadow-2xl hover:scale-105 active:scale-95 transition-transform border-4 border-white">
                    <svg class="w-8 h-8 ml-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                </button>
            </div>
        </div>

        <!-- Result / Initial Prompt -->
        <div x-show="photoCaptured || !cameraActive" class="relative rounded-3xl overflow-hidden bg-gray-50 dark:bg-slate-800 shadow-inner aspect-square flex flex-col items-center justify-center border-2 border-dashed border-gray-300 dark:border-slate-600 transition-colors duration-300 group">
            
            <template x-if="state">
                <img :src="state" x-transition.opacity.duration.700ms class="absolute inset-0 w-full h-full object-cover">
            </template>
            
            <!-- Empty State UI -->
            <div x-show="!state && !cameraActive" class="p-8 text-center z-10 w-full">
                <div class="w-24 h-24 mx-auto bg-primary-50 dark:bg-slate-700/50 text-primary-600 dark:text-primary-400 rounded-full flex items-center justify-center mb-6 shadow-sm border border-primary-100 dark:border-slate-600">
                    <svg class="w-12 h-12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path></svg>
                </div>
                <h3 class="text-xl font-bold text-gray-900 dark:text-white mb-2">Verifikasi Wajah</h3>
                <p class="text-sm text-gray-500 dark:text-gray-400 mb-8 leading-relaxed">Kami memerlukan foto wajah Anda sebagai bagian dari prosedur keamanan.</p>
                
                <div class="flex flex-col gap-3 justify-center w-full max-w-[240px] mx-auto">
                    <button type="button" @click.prevent="startCamera" class="w-full py-3.5 bg-primary-600 hover:bg-primary-700 text-white text-sm font-bold rounded-2xl shadow-lg transition-colors flex items-center justify-center">
                        <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"></path></svg>
                        Buka Kamera
                    </button>
                    <!-- Fallback File Input -->
                    <label class="w-full py-3.5 bg-white dark:bg-slate-700 hover:bg-gray-50 dark:hover:bg-slate-600 text-gray-700 dark:text-gray-200 text-sm font-bold rounded-2xl shadow-sm border border-gray-200 dark:border-slate-600 cursor-pointer transition-colors flex items-center justify-center">
                        <svg class="w-5 h-5 mr-2 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"></path></svg>
                        Unggah dari Galeri
                        <input type="file" accept="image/*" capture="user" class="hidden" @change="handleFile">
                    </label>
                </div>
            </div>

            <!-- Retake Overlay -->
            <div x-show="state" class="absolute inset-0 bg-black/60 opacity-0 group-hover:opacity-100 transition-opacity flex items-center justify-center z-20 backdrop-blur-sm">
                <button type="button" @click.prevent="retakePhoto" class="px-8 py-4 bg-white text-gray-900 rounded-full font-bold shadow-2xl flex items-center transform hover:scale-105 active:scale-95 transition-all text-sm">
                    <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path></svg>
                    Ambil Ulang Foto
                </button>
            </div>
        </div>
        
        <canvas x-ref="canvas" class="hidden"></canvas>
    </div>
</x-dynamic-component>
