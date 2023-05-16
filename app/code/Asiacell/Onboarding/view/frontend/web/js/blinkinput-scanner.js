define(
    [
        'jquery',
        'mage/url',
        'mage/translate',
        'Ooredoo_Onboarding/js/blinkinput-sdk'
    ], function ($, urlBuilder, $t, BlinkInputSDK) {
        'use strict';

        // General UI helpers
        const initialMessageEl = document.getElementById("sim-id-error");

        // UI elements for scanning feedback
        const cameraFeed = document.getElementById("camera-feed");
        const cameraFeedback = document.getElementById("camera-feedback");
        const drawContext = cameraFeedback.getContext("2d");
        var videoRecognizer = null,
            recognizerRunner = null,
            simNumberRecognizer = null,
            licenseKey,
            baseUrl = urlBuilder.build('').trim() == '' ? window.location.origin+'/' : urlBuilder.build('');

        /**
         * Initialize and load WASM SDK.
         */
        function main() {
            // Check if browser has proper support for WebAssembly
            if (!BlinkInputSDK.isBrowserSupported()) {
                initialMessageEl.innerText = $t('This browser is not supported!');
                initialMessageEl?.classList.remove('d-none');
                return;
            }

            // 1. It's possible to obtain a free trial license key on microblink.com
            if (licenseKey.trim() == '') {
                initialMessageEl.innerText = $t('License Key is missing!');
                initialMessageEl?.classList.remove('d-none');
                return;
            }

            // 2. Create instance of SDK load settings with your license key
            const loadSettings = new BlinkInputSDK.WasmSDKLoadSettings(licenseKey);

            // [OPTIONAL] Change default settings
            // Show or hide hello message in browser console when WASM is successfully loaded
            loadSettings.allowHelloMessage = true;

            // Set absolute location of the engine, i.e. WASM and support JS files
            loadSettings.engineLocation = baseUrl+'microblink/blinkinput-in-browser/resources';

            // 3. Load SDK
            BlinkInputSDK.loadWasmModule(loadSettings).then(
                (sdk) => {
                    document.getElementById("screen-start")?.classList.remove("d-none");
                    document.getElementById("start-scan")?.addEventListener("click", (ev) => {
                        ev.preventDefault();
                        startScan(sdk);
                    });
                    document.getElementById("close-scan")?.addEventListener("click", (ev) => {
                        ev.preventDefault();
                        stopScan();
                    });
                },
            (error) => {
                initialMessageEl.innerText = $t('Error while loading scanner. Please reload page.');
                initialMessageEl?.classList.remove('d-none');
                console.error('Failed to load SDK!', error);
            });
        }

        /**
         * Scan Sim Number.
         */
        async function startScan(sdk) {
            initialMessageEl?.classList.add('d-none');

            // 1. Create a recognizer objects which will be used to recognize single image or stream of images.
            //
            // In this example, we create a BarcodeRecognizer, which knows how to scan barcodes and extracts information from them.
            simNumberRecognizer = await BlinkInputSDK.createSimNumberRecognizer(sdk);

            // [OPTIONAL] Create a callbacks object that will receive recognition events, such as detected object location etc.
            const callbacks = { onQuadDetection: (quad) => drawQuad(quad) };

            // 2. Create a RecognizerRunner object which orchestrates the recognition with one or more
            //    recognizer objects.
            recognizerRunner = await BlinkInputSDK.createRecognizerRunner(
                // SDK instance to use
                sdk,
                // List of recognizer objects that will be associated with created RecognizerRunner object
                [simNumberRecognizer],
                // [OPTIONAL] Should recognition pipeline stop as soon as first recognizer in chain finished recognition
                false,
                // [OPTIONAL] Callbacks object that will receive recognition events
                callbacks
            );

            try {
                // 3. Create a VideoRecognizer object and attach it to HTMLVideoElement that will be used for displaying the camera feed
                videoRecognizer = await BlinkInputSDK.VideoRecognizer.createVideoRecognizerFromCameraStream(
                    cameraFeed,
                    recognizerRunner
                );

                document.getElementById("screen-start")?.classList.add("d-none");
                document.getElementById("screen-scanning")?.classList.remove("d-none");
                document.getElementById("screen-scanning-close")?.classList.remove("d-none");
                $('.sim-id-wrapper').removeClass('simid-active');

                // 4. Start the recognition and await for the results
                const processResult = await videoRecognizer.recognize();

                // 5. If recognition was successful, obtain the result and display it
                if (processResult !== BlinkInputSDK.RecognizerResultState.Empty) {
                    const simNumberResult = await simNumberRecognizer.getResult();
                    if (simNumberResult.state !== BlinkInputSDK.RecognizerResultState.Empty) {
                        console.log('Barcode result', simNumberResult);
                        if (simNumberResult.simNumber) {
                            $('.sim-id, #sim-id').val(simNumberResult.simNumber);
                            $('.sim-id-wrapper').addClass('simid-active');
                        } else {
                            initialMessageEl.innerText = $t('Could not extract information! Please try again.');
                            initialMessageEl?.classList.remove('d-none');
                        }
                    }
                } else {
                    /* initialMessageEl.innerText = $t('Could not extract information! Please try with another barcode.');
                    initialMessageEl?.classList.remove('d-none'); */
                }

                // 7. Release all resources allocated on the WebAssembly heap and associated with camera stream
                // Release browser resources associated with the camera stream
                videoRecognizer?.releaseVideoFeed();

                // Release memory on WebAssembly heap used by the RecognizerRunner
                recognizerRunner?.delete();

                // Release memory on WebAssembly heap used by the recognizer
                simNumberRecognizer?.delete();

                // Clear any leftovers drawn to canvas
                clearDrawCanvas();

                // Hide scanning screen and show scan button again
                document.getElementById("screen-start")?.classList.remove("d-none");
                document.getElementById("screen-scanning")?.classList.add("d-none");
                document.getElementById("screen-scanning-close")?.classList.add("d-none");
            } catch (error) {
                var errorReason = '';
                switch (error.code) {
                    case 'VIDEO_RECOGNIZER_CAMERA_IN_USE':
                        errorReason = 'CameraInUse'; /** Unable to start playing because camera is already in use. */
                        initialMessageEl.innerText = $t('We are unable to use camera as it is already in use.');
                        initialMessageEl?.classList.remove('d-none');
                        break;
                    case 'VIDEO_RECOGNIZER_CAMERA_MISSING':
                        errorReason = 'CameraNotFound'; /** Camera with requested features is not available on current device. */
                        initialMessageEl.innerText = $t('We are unable to detect camera on this device.');
                        initialMessageEl?.classList.remove('d-none');
                        break;
                    case 'VIDEO_RECOGNIZER_CAMERA_NOT_ALLOWED':
                        errorReason = 'CameraNotAllowed'; /** Camera access was not granted by the user. */
                        initialMessageEl.innerText = $t('Please allow camera access to continue.');
                        initialMessageEl?.classList.remove('d-none');
                        break;
                    case 'VIDEO_RECOGNIZER_CAMERA_UNAVAILABLE':
                        errorReason = 'CameraNotAvailable'; /** Camera is currently not available due to a OS or hardware error. */
                        initialMessageEl.innerText = $t('Currently camera is not available.');
                        initialMessageEl?.classList.remove('d-none');
                        break;
                }

                // Release memory on WebAssembly heap used by the RecognizerRunner
                recognizerRunner?.delete();

                // Release memory on WebAssembly heap used by the recognizer
                simNumberRecognizer?.delete();

                // Clear any leftovers drawn to canvas
                clearDrawCanvas();

                // Hide scanning screen and show scan button again
                document.getElementById("screen-start")?.classList.remove("d-none");
                document.getElementById("screen-scanning")?.classList.add("d-none");
                document.getElementById("screen-scanning-close")?.classList.add("d-none");
            }
        }

        /**
         * Utility functions for drawing detected quadrilateral onto canvas.
         */
        function drawQuad(quad) {
            clearDrawCanvas();

            // Based on detection status, show appropriate color and message
            setupColor(quad);

            applyTransform(quad.transformMatrix);
            drawContext.beginPath();
            drawContext.moveTo(quad.topLeft.x, quad.topLeft.y);
            drawContext.lineTo(quad.topRight.x, quad.topRight.y);
            drawContext.lineTo(quad.bottomRight.x, quad.bottomRight.y);
            drawContext.lineTo(quad.bottomLeft.x, quad.bottomLeft.y);
            drawContext.closePath();
            drawContext.stroke();
        }

        /**
         * This function will make sure that coordinate system associated with detectionResult
         * canvas will match the coordinate system of the image being recognized.
         */
        function applyTransform(transformMatrix) {
            const canvasAR = cameraFeedback.width / cameraFeedback.height;
            const videoAR = cameraFeed.videoWidth / cameraFeed.videoHeight;

            let xOffset = 0;
            let yOffset = 0;
            let scaledVideoHeight = 0;
            let scaledVideoWidth = 0;

            if (canvasAR > videoAR) {
                // pillarboxing: https://en.wikipedia.org/wiki/Pillarbox
                scaledVideoHeight = cameraFeedback.height;
                scaledVideoWidth = videoAR * scaledVideoHeight;
                xOffset = (cameraFeedback.width - scaledVideoWidth) / 2.0;
            } else {
                // letterboxing: https://en.wikipedia.org/wiki/Letterboxing_(filming)
                scaledVideoWidth = cameraFeedback.width;
                scaledVideoHeight = scaledVideoWidth / videoAR;
                yOffset = (cameraFeedback.height - scaledVideoHeight) / 2.0;
            }

            // first transform canvas for offset of video preview within the HTML video element (i.e. correct letterboxing or pillarboxing)
            drawContext.translate(xOffset, yOffset);
            // second, scale the canvas to fit the scaled video
            drawContext.scale(
                scaledVideoWidth / cameraFeed.videoWidth,
                scaledVideoHeight / cameraFeed.videoHeight
            );

            // finally, apply transformation from image coordinate system to
            // https://developer.mozilla.org/en-US/docs/Web/API/CanvasRenderingContext2D/setTransform
            drawContext.transform(
                transformMatrix[0],
                transformMatrix[3],
                transformMatrix[1],
                transformMatrix[4],
                transformMatrix[2],
                transformMatrix[5]
            );
        }

        function clearDrawCanvas() {
            cameraFeedback.width = cameraFeedback.clientWidth;
            cameraFeedback.height = cameraFeedback.clientHeight;
            drawContext.clearRect(
                0,
                0,
                cameraFeedback.width,
                cameraFeedback.height
            );
        }

        function setupColor(displayable) {
            let color = "#FFFF00FF";
            if (displayable.detectionStatus === 0) {
                color = "#FF0000FF";
            } else if (displayable.detectionStatus === 1) {
                color = "#00FF00FF";
            }

            drawContext.fillStyle = color;
            drawContext.strokeStyle = color;
            drawContext.lineWidth = 5;
        }

        async function stopScan() {
            videoRecognizer?.releaseVideoFeed();

            // Release memory on WebAssembly heap used by the RecognizerRunner
            recognizerRunner?.delete();

            // Release memory on WebAssembly heap used by the recognizer
            simNumberRecognizer?.delete();

            // Clear any leftovers drawn to canvas
            clearDrawCanvas();
            document.getElementById("screen-start")?.classList.remove("d-none");
            document.getElementById("screen-scanning-close")?.classList.add("d-none");
            initialMessageEl.innerText = $t('Please scan barcode to continue.');
            initialMessageEl?.classList.remove('d-none');
        }

        return function(config) {
            licenseKey = config.licenseKey;

            $(document).ready(function() {
                main();
            });
        }
    }
);
