import './bootstrap';

// Import Zoom SDK (will be used in meeting pages)
// The zoom-sdk.js module is imported directly in the meeting.blade.php view
// This ensures it's only loaded when needed
export { default as zoomSDK } from './zoom-sdk';
