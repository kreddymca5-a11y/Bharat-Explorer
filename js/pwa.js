"use strict";

/*
 * Bharat Explorer
 * PWA Installation and Update Manager
 */

(() => {

    let deferredPrompt = null;
    let registration = null;
    let waitingWorker = null;
    let updateRequested = false;
    let refreshing = false;
    let updateTimer = null;

    const installButton =
        document.getElementById("pwaInstallButton");

    const updateButton =
        document.getElementById("pwaUpdateButton");

    const statusMessage =
        document.getElementById("pwaStatus");

    const installHelp =
        document.getElementById("pwaInstallHelp");

    const panel =
        document.getElementById("pwaPanel");

    const standaloneMode =
        window.matchMedia("(display-mode: standalone)");


    // ==========================================
    // 1. STATUS MESSAGE
    // ==========================================

    function showStatus(message) {

        if (statusMessage) {
            statusMessage.textContent = message;
        }

    }


    // ==========================================
    // 2. INSTALLED APPLICATION DETECTION
    // ==========================================

    function isStandalone() {

        return (
            standaloneMode.matches ||
            navigator.standalone === true
        );

    }


    function updateInstallInterface() {

        const installed = isStandalone();

        if (installButton) {

            installButton.hidden =
                installed || !deferredPrompt;

        }

        if (installHelp) {

            installHelp.hidden =
                installed || Boolean(deferredPrompt);

        }

        if (installed) {

            showStatus(
                "Bharat Explorer is running in app mode."
            );

        } else if (deferredPrompt) {

            showStatus(
                "Install Bharat Explorer for an app-like experience."
            );

        } else {

            showStatus(
                "Installation availability depends on your browser."
            );

        }

    }


    // ==========================================
    // 3. CAPTURE INSTALLATION PROMPT
    // ==========================================

    window.addEventListener(
        "beforeinstallprompt",
        (event) => {

            event.preventDefault();

            deferredPrompt = event;

            updateInstallInterface();

        }
    );


    // ==========================================
    // 4. INSTALL APPLICATION
    // ==========================================

    if (installButton) {

        installButton.addEventListener(
            "click",
            async () => {

                if (!deferredPrompt) {
                    return;
                }

                const promptEvent = deferredPrompt;

                deferredPrompt = null;

                installButton.disabled = true;

                try {

                    await promptEvent.prompt();

                    const result =
                        await promptEvent.userChoice;

                    updateInstallInterface();

                    if (result.outcome === "accepted") {

                        showStatus(
                            "Installation accepted."
                        );

                    } else {

                        showStatus(
                            "Installation cancelled. You can install later using your browser menu."
                        );

                    }

                } catch (error) {

                    console.error(
                        "PWA installation error:",
                        error
                    );

                    updateInstallInterface();

                    showStatus(
                        "Unable to open the installation prompt."
                    );

                } finally {

                    installButton.disabled = false;

                }

            }
        );

    }


    // ==========================================
    // 5. APPLICATION INSTALLED EVENT
    // ==========================================

    window.addEventListener(
        "appinstalled",
        () => {

            deferredPrompt = null;

            if (installButton) {
                installButton.hidden = true;
            }

            if (installHelp) {
                installHelp.hidden = true;
            }

            showStatus(
                "Bharat Explorer installed successfully."
            );

        }
    );


    if (standaloneMode.addEventListener) {

        standaloneMode.addEventListener(
            "change",
            updateInstallInterface
        );

    }


    // ==========================================
    // 6. APPLICATION UPDATE DETECTION
    // ==========================================

    function showUpdate(worker) {

        waitingWorker = worker;

        if (updateButton) {

            updateButton.hidden = false;

            updateButton.disabled = false;

            updateButton.textContent =
                "Update Application";

        }

        showStatus(
            "A new version of Bharat Explorer is available."
        );

    }


    function monitorUpdates(reg) {

        if (
            reg.waiting &&
            navigator.serviceWorker.controller
        ) {

            showUpdate(reg.waiting);

        }

        reg.addEventListener(
            "updatefound",
            () => {

                const newWorker = reg.installing;

                if (!newWorker) {
                    return;
                }

                newWorker.addEventListener(
                    "statechange",
                    () => {

                        if (
                            newWorker.state === "installed" &&
                            navigator.serviceWorker.controller
                        ) {

                            showUpdate(newWorker);

                        }

                    }
                );

            }
        );

    }


    // ==========================================
    // 7. APPLY APPLICATION UPDATE
    // ==========================================

    if (updateButton) {

        updateButton.addEventListener(
            "click",
            () => {

                const worker =
                    registration?.waiting ||
                    waitingWorker;

                if (
                    !worker ||
                    worker.state !== "installed"
                ) {

                    showStatus(
                        "No pending update is currently available."
                    );

                    updateButton.hidden = true;

                    return;

                }

                updateRequested = true;

                clearTimeout(updateTimer);

                updateTimer = setTimeout(() => {

                    if (!updateRequested || refreshing) {
                        return;
                    }

                    clearTimeout(updateTimer);
                    updateRequested = false;

                    updateButton.disabled = false;

                    updateButton.textContent =
                        "Update Application";

                    showStatus(
                        "Update is taking longer than expected. Please refresh or try again."
                    );

                }, 15000);

                updateButton.disabled = true;

                updateButton.textContent =
                    "Updating...";

                showStatus(
                    "Applying the application update."
                );

                try {

                    worker.postMessage({
                        type: "SKIP_WAITING"
                    });

                } catch (error) {

                    clearTimeout(updateTimer);
                    updateRequested = false;

                    updateButton.disabled = false;

                    updateButton.textContent =
                        "Update Application";

                    showStatus(
                        "Unable to apply the update. Please try again."
                    );

                }

            }
        );

    }


    // ==========================================
    // 8. SERVICE WORKER REGISTRATION
    // ==========================================

    async function registerServiceWorker() {

        try {

            registration =
                await navigator.serviceWorker.register(
                    "./service-worker.js",
                    {
                        scope: "./",
                        updateViaCache: "none"
                    }
                );

            console.log(
                "[Bharat Explorer] Service worker registered.",
                registration.scope
            );

            monitorUpdates(registration);

            try {

                await registration.update();

            } catch (error) {

                console.warn(
                    "Unable to check for application updates:",
                    error
                );

            }

        } catch (error) {

            console.error(
                "Service worker registration failed:",
                error
            );

            showStatus(
                "Application installation or offline support is currently unavailable."
            );

        }

    }


    // ==========================================
    // 9. RELOAD AFTER APPROVED UPDATE
    // ==========================================

    if ("serviceWorker" in navigator) {

        navigator.serviceWorker.addEventListener(
            "controllerchange",
            () => {

                if (refreshing) {
                    return;
                }

                if (updateRequested) {

                    clearTimeout(updateTimer);
                    refreshing = true;

                    window.location.reload();

                } else {

                    waitingWorker = null;

                    if (updateButton) {
                        updateButton.hidden = true;
                    }

                }

            }
        );

    }


    // ==========================================

    // Network connection indicator.

    const connectionIndicator =
        document.createElement("p");

    connectionIndicator.className = "pwa-status";

    connectionIndicator.setAttribute("role", "status");

    connectionIndicator.setAttribute(
        "aria-live", "polite"
    );

    function updateNetworkStatus() {

        connectionIndicator.textContent =
            navigator.onLine
                ? "Network available"
                : "Offline - reconnect to access live features.";

        connectionIndicator.style.color =
            navigator.onLine
                ? "#146c43"
                : "#b45309";

    }

    if (panel) {

        panel.appendChild(connectionIndicator);

        updateNetworkStatus();

        window.addEventListener(
            "online",
            updateNetworkStatus
        );

        window.addEventListener(
            "offline",
            updateNetworkStatus
        );

    }

    // 10. INITIALIZE PWA
    // ==========================================

    if (panel) {
        panel.hidden = false;
    }

    updateInstallInterface();

    if (
        "serviceWorker" in navigator &&
        window.isSecureContext
    ) {

        registerServiceWorker();

    } else {

        showStatus(
            "PWA features require a supported browser and a secure connection."
        );

    }

})();