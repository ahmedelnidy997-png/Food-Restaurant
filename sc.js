// ========================
// Restaurant Management System - Complete JavaScript File
// ========================

// Menu Items Database
const menuItems = [
  {
    id: 1,
    name: "Quattro Formaggi Pasta",
    category: "pasta",
    price: 25,
    description: "Creamy four cheese pasta with fresh herbs",
    image: "offer1.png",
  },
  {
    id: 2,
    name: "Vegetarian Pasta",
    category: "pasta",
    price: 20,
    description: "Fresh vegetables with penne in tomato sauce",
    image: "offer2.png",
  },
  {
    id: 3,
    name: "Gluten-Free Pasta",
    category: "pasta",
    price: 22,
    description: "Healthy gluten-free pasta with vegetables",
    image: "offer3.png",
  },
  {
    id: 4,
    name: "Margherita Pizza",
    category: "pizza",
    price: 18,
    description: "Classic pizza with fresh mozzarella and basil",
    image: "offer1.png",
  },
  {
    id: 5,
    name: "Pepperoni Pizza",
    category: "pizza",
    price: 22,
    description: "Loaded with pepperoni and mozzarella cheese",
    image: "offer2.png",
  },
  {
    id: 6,
    name: "Veggie Supreme Pizza",
    category: "pizza",
    price: 24,
    description: "Loaded with fresh vegetables and cheese",
    image: "offer3.png",
  },
  {
    id: 7,
    name: "Classic Burger",
    category: "burger",
    price: 15,
    description: "Juicy beef patty with lettuce, tomato, and cheese",
    image: "offer1.png",
  },
  {
    id: 8,
    name: "Chicken Burger",
    category: "burger",
    price: 16,
    description: "Grilled chicken breast with special sauce",
    image: "offer2.png",
  },
  {
    id: 9,
    name: "Veggie Burger",
    category: "burger",
    price: 14,
    description: "Plant-based patty with fresh vegetables",
    image: "offer3.png",
  },
  {
    id: 10,
    name: "Caesar Salad",
    category: "salad",
    price: 12,
    description: "Fresh romaine lettuce with caesar dressing",
    image: "offer1.png",
  },
  {
    id: 11,
    name: "Greek Salad",
    category: "salad",
    price: 13,
    description: "Fresh vegetables with feta cheese and olives",
    image: "offer2.png",
  },
  {
    id: 12,
    name: "Chocolate Cake",
    category: "dessert",
    price: 8,
    description: "Rich chocolate cake with chocolate frosting",
    image: "offer3.png",
  },
  {
    id: 13,
    name: "Tiramisu",
    category: "dessert",
    price: 10,
    description: "Classic Italian dessert with coffee flavor",
    image: "offer1.png",
  },
];

// Global State
let cart = JSON.parse(localStorage.getItem("cart")) || [];
let currentUser = JSON.parse(localStorage.getItem("currentUser")) || null;
let orders = JSON.parse(localStorage.getItem("orders")) || [];
let selectedRating = 0;
let selectedPaymentMethod = null;

// ========================
// INITIALIZATION
// ========================
document.addEventListener("DOMContentLoaded", function () {
  initializeMenu();
  updateCartCount();
  updateAuthUI();
  initializeEventListeners();
  initializeStickyNavbar();
  initializeScrollEffects();
  initializeMobileMenu();
  initializePaymentSystem();
  fixAdminLink();
});

// ========================
// MENU FUNCTIONS
// ========================
function initializeMenu() {
  displayMenuItems("all");
  const filterBtns = document.querySelectorAll(".filter-btn");
  filterBtns.forEach((btn) => {
    btn.addEventListener("click", function () {
      filterBtns.forEach((b) => b.classList.remove("active"));
      this.classList.add("active");
      displayMenuItems(this.getAttribute("data-category"));
    });
  });
}

function displayMenuItems(category) {
  const container = document.getElementById("menuItems");
  const filtered =
    category === "all"
      ? menuItems
      : menuItems.filter((item) => item.category === category);
  container.innerHTML = filtered
    .map(
      (item) => `
    <div class="menu-item reveal">
      <img src="${item.image}" alt="${item.name}">
      <h3>${item.name}</h3>
      <p>${item.description}</p>
      <div class="price">$${item.price}</div>
      <button onclick="addToCart(${item.id})">Add to Cart</button>
    </div>
  `
    )
    .join("");
  setTimeout(
    () =>
      document
        .querySelectorAll(".menu-item.reveal")
        .forEach((el) => el.classList.add("active")),
    100
  );
}

// ========================
// CART FUNCTIONS
// ========================
function addToCart(itemId) {
  const item = menuItems.find((i) => i.id === itemId);
  const existing = cart.find((i) => i.id === itemId);
  if (existing) {
    existing.quantity++;
  } else {
    cart.push({ ...item, quantity: 1 });
  }
  localStorage.setItem("cart", JSON.stringify(cart));
  updateCartCount();
  showNotification("Item added to cart!");
}

function removeFromCart(itemId) {
  cart = cart.filter((item) => item.id !== itemId);
  localStorage.setItem("cart", JSON.stringify(cart));
  updateCartCount();
  displayCart();
}

function updateQuantity(itemId, change) {
  const item = cart.find((i) => i.id === itemId);
  if (item) {
    item.quantity += change;
    if (item.quantity <= 0) {
      removeFromCart(itemId);
    } else {
      localStorage.setItem("cart", JSON.stringify(cart));
      displayCart();
      updateCartCount();
    }
  }
}

function updateCartCount() {
  document.getElementById("cartCount").textContent = cart.reduce(
    (sum, item) => sum + item.quantity,
    0
  );
}

function displayCart() {
  const container = document.getElementById("cartItems");
  const totalEl = document.getElementById("cartTotal");
  if (cart.length === 0) {
    container.innerHTML =
      '<div class="empty-cart"><p>Your cart is empty</p></div>';
    totalEl.textContent = "0";
    return;
  }
  const total = cart.reduce((sum, item) => sum + item.price * item.quantity, 0);
  container.innerHTML = cart
    .map(
      (item) => `
    <div class="cart-item">
      <div class="cart-item-info">
        <h4>${item.name}</h4>
        <p>$${item.price} each</p>
      </div>
      <div class="cart-item-controls">
        <button onclick="updateQuantity(${item.id}, -1)">-</button>
        <span>${item.quantity}</span>
        <button onclick="updateQuantity(${item.id}, 1)">+</button>
        <button class="remove-item" onclick="removeFromCart(${item.id})">Remove</button>
      </div>
    </div>
  `
    )
    .join("");
  totalEl.textContent = total.toFixed(2);
}

function clearCart() {
  if (confirm("Are you sure you want to clear your cart?")) {
    cart = [];
    localStorage.setItem("cart", JSON.stringify(cart));
    updateCartCount();
    displayCart();
  }
}

// ========================
// AUTHENTICATION
// ========================
function updateAuthUI() {
  const authBtn = document.getElementById("authBtn");
  if (currentUser) {
    authBtn.textContent = currentUser.name;
    authBtn.onclick = (e) => {
      e.preventDefault();
      openProfileModal();
    };
  } else {
    authBtn.textContent = "Login";
    authBtn.onclick = (e) => {
      e.preventDefault();
      openAuthModal();
    };
  }
}

function login(email, password) {
  const users = JSON.parse(localStorage.getItem("users")) || [];
  const user = users.find((u) => u.email === email && u.password === password);
  if (user) {
    currentUser = user;
    localStorage.setItem("currentUser", JSON.stringify(currentUser));
    updateAuthUI();
    closeModal("authModal");
    showNotification("Login successful!");
    return true;
  }
  alert("Invalid email or password");
  return false;
}

function register(name, email, password, phone) {
  const users = JSON.parse(localStorage.getItem("users")) || [];
  if (users.find((u) => u.email === email)) {
    alert("Email already exists");
    return false;
  }
  const newUser = {
    id: Date.now(),
    name,
    email,
    password,
    phone,
    wallet_balance: 1000.0,
  };
  users.push(newUser);
  localStorage.setItem("users", JSON.stringify(users));
  currentUser = newUser;
  localStorage.setItem("currentUser", JSON.stringify(currentUser));
  updateAuthUI();
  closeModal("authModal");
  showNotification("Registration successful!");
  return true;
}

function logout() {
  currentUser = null;
  localStorage.removeItem("currentUser");
  updateAuthUI();
  closeModal("profileModal");
  showNotification("Logged out successfully");
}

// ========================
// CHECKOUT & ORDERS
// ========================
function openCheckout() {
  if (!currentUser) {
    alert("Please login to place an order");
    openAuthModal();
    return;
  }
  if (cart.length === 0) {
    alert("Your cart is empty");
    return;
  }
  const modal = document.getElementById("checkoutModal");
  const total = cart.reduce((sum, item) => sum + item.price * item.quantity, 0);
  document.getElementById("checkoutItems").innerHTML = cart
    .map(
      (item) => `
    <div class="checkout-item">
      <span>${item.name} x ${item.quantity}</span>
      <span>$${(item.price * item.quantity).toFixed(2)}</span>
    </div>
  `
    )
    .join("");
  document.getElementById("checkoutTotal").textContent = total.toFixed(2);
  modal.style.display = "block";
  closeModal("cartModal");
  updateWalletBalance();
}

function displayOrders() {
  if (!currentUser) {
    alert("Please login first");
    return;
  }
  const userOrders = orders.filter((o) => o.userId === currentUser.id);
  const container = document.getElementById("ordersList");
  if (userOrders.length === 0) {
    container.innerHTML = '<div class="empty-cart"><p>No orders yet</p></div>';
    return;
  }
  container.innerHTML = userOrders
    .map(
      (order) => `
    <div class="order-card">
      <h4>Order #${order.id}</h4>
      <p><strong>Date:</strong> ${order.date}</p>
      <p><strong>Total:</strong> $${order.total.toFixed(2)}</p>
      <p><strong>Payment:</strong> ${order.paymentMethod}</p>
      <p><strong>Address:</strong> ${order.address}</p>
      <span class="order-status status-${order.status
        .toLowerCase()
        .replace(" ", "")}">${order.status}</span>
      <ul class="order-items-list">
        ${order.items
          .map((item) => `<li>${item.name} x ${item.quantity}</li>`)
          .join("")}
      </ul>
      ${
        order.status === "Delivered" && !order.rated
          ? `<button class="rate-order-btn" onclick="openRatingModal(${order.id})">Rate Order</button>`
          : ""
      }
      ${
        order.rated
          ? '<p style="color: orange; margin-top: 10px;">✓ Rated</p>'
          : ""
      }
    </div>
  `
    )
    .join("");
}

function updateOrderStatus(orderId, status) {
  const order = orders.find((o) => o.id === orderId);
  if (order) {
    order.status = status;
    localStorage.setItem("orders", JSON.stringify(orders));
    showNotification(`Order #${orderId} is now ${status}`);
  }
}

// ========================
// RATING SYSTEM
// ========================
function openRatingModal(orderId) {
  document.getElementById("ratingOrderId").value = orderId;
  selectedRating = 0;
  document
    .querySelectorAll(".rating-star")
    .forEach((star) => star.classList.remove("active"));
  document.getElementById("ratingModal").style.display = "block";
}

function submitRating(orderId, rating, comment) {
  const order = orders.find((o) => o.id === orderId);
  if (order) {
    order.rated = true;
    order.rating = rating;
    order.comment = comment;
    localStorage.setItem("orders", JSON.stringify(orders));
    closeModal("ratingModal");
    showNotification("Thank you for your rating!");
    displayOrders();
  }
}

// ========================
// MODAL FUNCTIONS
// ========================
function openModal(modalId) {
  document.getElementById(modalId).style.display = "block";
}

function closeModal(modalId) {
  document.getElementById(modalId).style.display = "none";
}

function openAuthModal() {
  openModal("authModal");
}

function openProfileModal() {
  if (!currentUser) return;
  document.getElementById("profileName").textContent = currentUser.name;
  document.getElementById("profileEmail").textContent = currentUser.email;
  document.getElementById("profilePhone").textContent = currentUser.phone;
  openModal("profileModal");
}

// ========================
// EVENT LISTENERS
// ========================
function initializeEventListeners() {
  document.getElementById("cartBtn").addEventListener("click", (e) => {
    e.preventDefault();
    displayCart();
    openModal("cartModal");
  });

  document
    .getElementById("checkoutBtn")
    .addEventListener("click", openCheckout);
  document.getElementById("clearCartBtn").addEventListener("click", clearCart);

  document.querySelectorAll(".close").forEach((btn) => {
    btn.addEventListener("click", function () {
      this.closest(".modal").style.display = "none";
    });
  });

  window.addEventListener("click", (e) => {
    if (e.target.classList.contains("modal")) {
      e.target.style.display = "none";
    }
  });

  document
    .getElementById("loginFormElement")
    .addEventListener("submit", (e) => {
      e.preventDefault();
      login(
        document.getElementById("loginEmail").value,
        document.getElementById("loginPassword").value
      );
    });

  document
    .getElementById("registerFormElement")
    .addEventListener("submit", (e) => {
      e.preventDefault();
      register(
        document.getElementById("registerName").value,
        document.getElementById("registerEmail").value,
        document.getElementById("registerPassword").value,
        document.getElementById("registerPhone").value
      );
    });

  document.getElementById("showRegister").addEventListener("click", (e) => {
    e.preventDefault();
    document.getElementById("loginForm").style.display = "none";
    document.getElementById("registerForm").style.display = "block";
  });

  document.getElementById("showLogin").addEventListener("click", (e) => {
    e.preventDefault();
    document.getElementById("registerForm").style.display = "none";
    document.getElementById("loginForm").style.display = "block";
  });

  document.getElementById("viewOrdersBtn").addEventListener("click", () => {
    closeModal("profileModal");
    displayOrders();
    openModal("orderTrackingModal");
  });

  document.getElementById("logoutBtn").addEventListener("click", logout);

  document.querySelectorAll(".rating-star").forEach((star) => {
    star.addEventListener("click", function () {
      selectedRating = parseInt(this.getAttribute("data-rating"));
      document.querySelectorAll(".rating-star").forEach((s, index) => {
        s.classList.toggle("active", index < selectedRating);
      });
    });
  });

  document.getElementById("ratingForm").addEventListener("submit", (e) => {
    e.preventDefault();
    const orderId = parseInt(document.getElementById("ratingOrderId").value);
    const comment = document.getElementById("ratingComment").value;
    if (selectedRating === 0) {
      alert("Please select a rating");
      return;
    }
    submitRating(orderId, selectedRating, comment);
  });

  document.getElementById("contactForm").addEventListener("submit", (e) => {
    e.preventDefault();
    showNotification("Message sent successfully!");
    e.target.reset();
  });

  document.querySelectorAll(".offer-order-btn").forEach((btn) => {
    btn.addEventListener("click", function () {
      const itemName = this.getAttribute("data-item");
      const item = menuItems.find((i) => i.name === itemName);
      if (item) addToCart(item.id);
    });
  });
}

// ========================
// NAVIGATION & SCROLL
// ========================
function initializeStickyNavbar() {
  const navbar = document.querySelector("#navbar");
  window.addEventListener("scroll", () => {
    navbar.classList.toggle("sticky", window.scrollY > 80);
  });
}

function initializeScrollEffects() {
  document.querySelectorAll('a[href^="#"]').forEach((link) => {
    link.addEventListener("click", function (e) {
      const targetID = this.getAttribute("href");
      if (targetID !== "#" && targetID !== "") {
        const target = document.querySelector(targetID);
        if (target) {
          e.preventDefault();
          target.scrollIntoView({ behavior: "smooth" });
          const nav = document.querySelector("#navbar nav");
          if (nav) nav.classList.remove("active");
        }
      }
    });
  });

  const sections = document.querySelectorAll(
    "header, #about, #menu, #offers, #contact"
  );
  const navLinks = document.querySelectorAll("#navbar ul li a");
  window.addEventListener("scroll", () => {
    let current = "";
    sections.forEach((section) => {
      if (window.scrollY >= section.offsetTop - 200) {
        current = section.getAttribute("id") || "home";
      }
    });
    navLinks.forEach((a) => {
      a.classList.toggle("active", a.getAttribute("href") === `#${current}`);
    });
  });

  const revealElements = document.querySelectorAll(".reveal");
  function reveal() {
    revealElements.forEach((el) => {
      if (el.getBoundingClientRect().top < window.innerHeight - 60) {
        el.classList.add("active");
      }
    });
  }
  window.addEventListener("scroll", reveal);
  reveal();

  let topBtn = document.createElement("div");
  topBtn.id = "scrollTopBtn";
  topBtn.innerHTML = "↑";
  document.body.appendChild(topBtn);
  window.addEventListener("scroll", () => {
    topBtn.style.display = window.scrollY > 350 ? "block" : "none";
  });
  topBtn.addEventListener("click", () =>
    window.scrollTo({ top: 0, behavior: "smooth" })
  );
}

function initializeMobileMenu() {
  const toggle = document.querySelector(".mobile-menu-toggle");
  const nav = document.querySelector("#navbar nav");
  if (toggle && nav) {
    toggle.addEventListener("click", () => nav.classList.toggle("active"));
  }
}

// ========================
// UTILITIES
// ========================
function showNotification(message) {
  const notification = document.createElement("div");
  notification.className = "success-message";
  notification.textContent = message;
  Object.assign(notification.style, {
    position: "fixed",
    top: "20px",
    right: "20px",
    zIndex: "10001",
    animation: "slideIn 0.3s ease",
  });
  document.body.appendChild(notification);
  setTimeout(() => {
    notification.style.animation = "slideOut 0.3s ease";
    setTimeout(() => notification.remove(), 300);
  }, 3000);
}

const style = document.createElement("style");
style.textContent = `
  @keyframes slideIn {
    from { transform: translateX(100%); opacity: 0; }
    to { transform: translateX(0); opacity: 1; }
  }
  @keyframes slideOut {
    from { transform: translateX(0); opacity: 1; }
    to { transform: translateX(100%); opacity: 0; }
  }
`;
document.head.appendChild(style);

// ========================
// PAYMENT SYSTEM
// ========================
function updateWalletBalance() {
  if (!currentUser) {
    const walletEl = document.getElementById("walletBalance");
    if (walletEl) walletEl.textContent = "Login Required";
    const walletOption = document.querySelector(
      '.payment-option[data-method="wallet"]'
    );
    if (walletOption) walletOption.classList.add("disabled");
    return;
  }

  if (currentUser.wallet_balance === undefined) {
    fetch(
      `http://localhost/restaurant/api/payment.php?action=balance&user_id=${currentUser.id}`
    )
      .then((res) => res.json())
      .then((data) => {
        if (data.success) {
          currentUser.wallet_balance = data.balance;
          localStorage.setItem("currentUser", JSON.stringify(currentUser));
          updateWalletBalance();
        }
      })
      .catch((err) => console.error("Error:", err));
    return;
  }

  const balance = parseFloat(currentUser.wallet_balance);
  const walletEl = document.getElementById("walletBalance");
  if (walletEl) walletEl.textContent = "$" + balance.toFixed(2);

  const total = cart.reduce((sum, item) => sum + item.price * item.quantity, 0);
  const walletOption = document.querySelector(
    '.payment-option[data-method="wallet"]'
  );
  if (!walletOption) return;

  if (balance < total) {
    walletOption.classList.add("disabled");
    const balanceText = walletOption.querySelector("p:last-child");
    if (balanceText) {
      balanceText.style.color = "#e74c3c";
      balanceText.textContent = "Insufficient Balance";
    }
  } else {
    walletOption.classList.remove("disabled");
  }
}

function initializePaymentSystem() {
  document.addEventListener("click", function (e) {
    if (e.target.closest(".payment-option")) {
      const option = e.target.closest(".payment-option");
      if (option.classList.contains("disabled")) {
        showPaymentMessage("Insufficient wallet balance", "error");
        return;
      }
      document
        .querySelectorAll(".payment-option")
        .forEach((opt) => opt.classList.remove("active"));
      option.classList.add("active");
      selectedPaymentMethod = option.getAttribute("data-method");
      const selectedInput = document.getElementById("selectedPaymentMethod");
      if (selectedInput) selectedInput.value = selectedPaymentMethod;

      const cardDetails = document.getElementById("cardDetails");
      if (cardDetails) {
        cardDetails.style.display =
          selectedPaymentMethod === "card" ? "block" : "none";
        ["cardNumber", "cardName", "cardExpiry", "cardCVV"].forEach((id) => {
          const el = document.getElementById(id);
          if (el) el.required = selectedPaymentMethod === "card";
        });
      }
      hidePaymentMessage();
    }
  });

  const checkoutForm = document.getElementById("checkoutForm");
  if (checkoutForm) {
    checkoutForm.addEventListener("submit", async function (e) {
      e.preventDefault();

      if (!selectedPaymentMethod) {
        showPaymentMessage("Please select a payment method", "error");
        return;
      }

      const total = cart.reduce(
        (sum, item) => sum + item.price * item.quantity,
        0
      );

      if (
        selectedPaymentMethod === "wallet" &&
        parseFloat(currentUser.wallet_balance) < total
      ) {
        showPaymentMessage("Insufficient wallet balance", "error");
        return;
      }

      if (selectedPaymentMethod === "card") {
        const cardNumber = document
          .getElementById("cardNumber")
          .value.replace(/\s/g, "");
        if (cardNumber.length < 13 || cardNumber.length > 19) {
          showPaymentMessage("Invalid card number", "error");
          return;
        }
      }

      const submitBtn = document.getElementById("placeOrderBtn");
      if (submitBtn) {
        submitBtn.disabled = true;
        submitBtn.innerHTML =
          '<i class="fas fa-spinner fa-spin"></i> Processing...';
      }

      try {
        const response = await fetch(
          "http://localhost/restaurant/api/payment.php?action=process",
          {
            method: "POST",
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify({
              user_id: currentUser.id,
              total: total,
              address: document.getElementById("deliveryAddress").value,
              phone: document.getElementById("deliveryPhone").value,
              notes: document.getElementById("orderNotes").value,
              payment_method: selectedPaymentMethod,
              items: cart,
            }),
          }
        );

        const result = await response.json();

        if (result.success) {
          if (selectedPaymentMethod === "wallet") {
            currentUser.wallet_balance = result.new_balance;
            localStorage.setItem("currentUser", JSON.stringify(currentUser));
          }
          cart = [];
          localStorage.setItem("cart", JSON.stringify(cart));
          updateCartCount();
          closeModal("checkoutModal");
          showNotification(
            "✅ Order placed successfully! Order #" + result.order_id
          );
          showOrderReceipt(result.order_id, result.transaction);
        } else {
          showPaymentMessage(result.message || "Payment failed", "error");
        }
      } catch (error) {
        console.error("Payment error:", error);
        showPaymentMessage("Connection error", "error");
      } finally {
        if (submitBtn) {
          submitBtn.disabled = false;
          submitBtn.innerHTML =
            '<i class="fas fa-check-circle"></i> Place Order';
        }
      }
    });
  }
}

function showPaymentMessage(message, type) {
  const messageDiv = document.getElementById("paymentMessage");
  if (!messageDiv) return;
  messageDiv.textContent = message;
  messageDiv.className = type;
  messageDiv.style.display = "block";
}

function hidePaymentMessage() {
  const messageDiv = document.getElementById("paymentMessage");
  if (messageDiv) messageDiv.style.display = "none";
}

function showOrderReceipt(orderId, transaction) {
  const html = `
    <div style="text-align: center; padding: 30px;">
      <div style="font-size: 80px; color: #2ecc71; margin-bottom: 20px;">
        <i class="fas fa-check-circle"></i>
      </div>
      <h2 style="color: #2c3e50; margin-bottom: 10px;">Order Confirmed!</h2>
      <p style="color: #7f8c8d; margin-bottom: 20px;">Your order has been placed successfully</p>
      <div style="background: #f8f9fa; padding: 20px; border-radius: 12px; margin: 20px 0; text-align: left;">
        <h3 style="color: #2c3e50; margin-bottom: 15px;">Order Details</h3>
        <p><strong>Order ID:</strong> #${orderId}</p>
        <p><strong>Payment Method:</strong> ${transaction.payment_method}</p>
        <p><strong>Amount:</strong> $${transaction.amount}</p>
        ${
          transaction.new_balance
            ? `<p><strong>New Balance:</strong> $${transaction.new_balance}</p>`
            : ""
        }
      </div>
      <button onclick="printReceipt(${orderId})" class="btn btn-primary" style="margin-right: 10px;">
        <i class="fas fa-print"></i> Print Receipt
      </button>
      <button onclick="closeModal('receiptModal')" class="btn btn-secondary">
        <i class="fas fa-times"></i> Close
      </button>
    </div>
  `;

  let modal = document.getElementById("receiptModal");
  if (!modal) {
    modal = document.createElement("div");
    modal.id = "receiptModal";
    modal.className = "modal";
    modal.innerHTML =
      '<div class="modal-content" style="max-width: 500px;"><div id="receiptContent"></div></div>';
    document.body.appendChild(modal);
  }
  document.getElementById("receiptContent").innerHTML = html;
  modal.style.display = "block";
}

function printReceipt(orderId) {
  window.open(`print_receipt.php?order_id=${orderId}`, "_blank");
}

// ========================
// ADMIN LINK FIX
// ========================
function fixAdminLink() {
  const adminLink = document.querySelector(".admin-link");
  if (adminLink) {
    const newLink = adminLink.cloneNode(true);
    adminLink.parentNode.replaceChild(newLink, adminLink);
    newLink.addEventListener("mouseenter", function () {
      this.style.boxShadow = "0 0 20px rgba(102, 126, 234, 0.8)";
    });
    newLink.addEventListener("mouseleave", function () {
      this.style.boxShadow = "";
    });
  }
}

console.log("✅ Restaurant System Loaded Successfully!");
