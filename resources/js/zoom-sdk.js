/**
 * Zoom Meeting SDK Integration
 * Chat disabled, Recording enabled
 */

import ZoomMtg from '@zoomus/websdk';

// Initialize SDK configuration (only when needed)
let sdkInitialized = false;

function initializeSDK() {
    if (sdkInitialized) {
        return;
    }
    
    try {
        // Configure Zoom SDK
        ZoomMtg.setZoomJSLib('https://source.zoom.us/2.18.3/lib', '/av');
        ZoomMtg.preLoadWasm();
        ZoomMtg.prepareWebSDK();
        sdkInitialized = true;
    } catch (error) {
        console.error('Failed to initialize Zoom SDK:', error);
        throw error;
    }
}

// SDK configuration with chat disabled
const zoomConfig = {
    leaveOnPageUnload: true,
    disableChat: true, // Chat disabled as per requirements
    showMeetingHeader: true,
    disableInvite: false,
    disableCallOut: false,
    disableRecord: false, // Recording enabled
    disableJoinAudio: false,
    audioPanelAlwaysOpen: false,
    showPureSharingContent: false,
    isSupportAV: true,
    isSupportChat: false, // Disable chat support
    isSupportNonverbal: true,
    isSupportBreakout: true,
    isSupportVideo: true,
    isSupportPhone: true,
    screenShare: true,
    videoDrag: true,
    sharingMode: 'both',
    videoHeader: true,
    isLockBottom: true,
    isSupportEnterAndExitFullScreen: true,
    isSupportShowPureSharingContent: true,
    isSupportSetting: true,
    meetingInfo: [],
    success: (success) => {
        console.log('Zoom SDK initialized successfully', success);
    },
    error: (error) => {
        console.error('Zoom SDK initialization error', error);
    }
};

/**
 * Initialize and join Zoom meeting
 * @param {Object} meetingData - Meeting data from backend
 * @param {string} signature - Meeting signature for authentication
 * @param {string} sdkKey - SDK Key
 */
export function joinZoomMeeting(meetingData, signature, sdkKey) {
    const {
        meetingNumber,
        userName,
        userEmail,
        passWord,
        role = 0 // 0 = participant, 1 = host
    } = meetingData;

    // Initialize SDK if not already done
    initializeSDK();

    // Initialize Zoom SDK
    ZoomMtg.init({
        ...zoomConfig,
        leaveOnPageUnload: true,
        patchJsMedia: true,
    });

    // Join meeting
    ZoomMtg.join({
        signature: signature,
        sdkKey: sdkKey,
        meetingNumber: meetingNumber,
        userName: userName,
        userEmail: userEmail,
        passWord: passWord,
        success: (success) => {
            console.log('Successfully joined meeting', success);
            
            // Hide chat UI elements since chat is disabled
            setTimeout(() => {
                const chatElements = document.querySelectorAll('[aria-label*="chat"], [aria-label*="Chat"], .zm-chat, #chat');
                chatElements.forEach(el => {
                    if (el) {
                        el.style.display = 'none';
                    }
                });
            }, 2000);
        },
        error: (error) => {
            console.error('Failed to join meeting', error);
            alert('Failed to join meeting: ' + (error.message || 'Unknown error'));
        }
    });
}

/**
 * Leave Zoom meeting
 */
export function leaveZoomMeeting() {
    ZoomMtg.leave({
        success: (success) => {
            console.log('Successfully left meeting', success);
        },
        error: (error) => {
            console.error('Error leaving meeting', error);
        }
    });
}

/**
 * Get meeting signature from backend
 */
export async function getMeetingSignature(meetingNumber, role = 0) {
    try {
        const response = await fetch('/zoom/signature', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
            },
            body: JSON.stringify({
                meeting_number: meetingNumber,
                role: role
            })
        });

        const data = await response.json();
        
        if (data.success) {
            return {
                signature: data.signature,
                sdkKey: data.sdk_key
            };
        } else {
            throw new Error(data.message || 'Failed to get signature');
        }
    } catch (error) {
        console.error('Error getting meeting signature:', error);
        throw error;
    }
}

// Auto-hide chat elements when SDK loads
document.addEventListener('DOMContentLoaded', () => {
    // Monitor for chat elements and hide them
    const observer = new MutationObserver(() => {
        const chatElements = document.querySelectorAll(
            '[aria-label*="chat" i], [aria-label*="Chat" i], .zm-chat, #chat, [data-testid*="chat" i]'
        );
        chatElements.forEach(el => {
            if (el && !el.hasAttribute('data-zoom-chat-hidden')) {
                el.style.display = 'none';
                el.setAttribute('data-zoom-chat-hidden', 'true');
            }
        });
    });

    observer.observe(document.body, {
        childList: true,
        subtree: true
    });
});

export default {
    joinZoomMeeting,
    leaveZoomMeeting,
    getMeetingSignature
};

