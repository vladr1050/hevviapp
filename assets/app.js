/*
 * Welcome to your app's main JavaScript file!
 *
 * We recommend including the built version of this JavaScript file
 * (and its CSS file) in your base layout (base.html.twig).
 */

// any CSS you import will output into a single css file (app.css in this case)
import './styles/app.css';
import './styles/admin.scss';

import './styles/tailwind.css'
import './styles/funding-logos.css'
import './styles/site-footer.css'
import './styles/site-header.css'
import './styles/seo-page.css'

import "@radix-ui/themes/styles.css";

// Start Stimulus application
import './stimulus_bootstrap.js';

// Load OrderOffer handler
import './order_offer_handler.js';

import { mountIslands } from "./react/mountIslands";

document.addEventListener("DOMContentLoaded", () => {
  mountIslands(document);
});
