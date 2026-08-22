const eventsData = [
      {
        title: "AI & Robotics Hackathon",
        date: "March 10, 2025",
        venue: "Main Auditorium",
        desc: "A 24-hour hackathon showcasing innovation in AI and robotics.",
        category: "technical",
        img: "https://source.unsplash.com/600x400/?robotics,ai"
      },
      {
        title: "Cultural Fest",
        date: "April 5, 2025",
        venue: "Open Ground",
        desc: "A celebration of diverse cultures with music, dance, and food stalls.",
        category: "cultural",
        img: "https://source.unsplash.com/600x400/?festival,culture"
      },
      {
        title: "Inter-College Football Tournament",
        date: "May 20, 2025",
        venue: "Sports Complex",
        desc: "Top teams competing for the championship trophy.",
        category: "sports",
        img: "https://source.unsplash.com/600x400/?football,sports"
      }
    ];

    const categoryTexts = {
      all: "Explore all events happening this year. Use the buttons above to filter by category.",
      technical: "💻 Dive into coding challenges, workshops, and innovation-driven events.",
      cultural: "🎭 Celebrate arts, traditions, and creativity in cultural showcases.",
      sports: "⚽ Cheer for your favorite teams in thrilling sporting competitions."
    };

    const eventsContainer = document.getElementById("events");
    const descBox = document.getElementById("category-description");

    // Render Events
    function renderEvents(category = "all") {
      eventsContainer.innerHTML = "";
      let filtered = category === "all" ? eventsData : eventsData.filter(e => e.category === category);

      filtered.forEach((event, index) => {
        const card = document.createElement("div");
        card.className = `event-card ${event.category}`;
        card.innerHTML = `
          <img class="event-image" src="${event.img}" alt="${event.title}" onclick="openLightbox(${index}, '${category}')">
          <h3 class="event-title">${event.title}</h3>
          <div class="event-date">📅 ${event.date}</div>
          <div class="event-venue">📍 ${event.venue}</div>
          <p class="event-desc">${event.desc}</p>
        `;
        eventsContainer.appendChild(card);
      });

      descBox.textContent = categoryTexts[category];
    }

    // Filter
    function filterEvents(category) {
      document.querySelectorAll(".filter-buttons button").forEach(btn => btn.classList.remove("active"));
      document.querySelector(`.filter-buttons button[onclick="filterEvents('${category}')"]`).classList.add("active");
      renderEvents(category);
    }

    // Navbar toggle
    function toggleMenu() {
      document.querySelector(".nav").classList.toggle("show");
    }

    // Lightbox
    let currentIndex = 0;
    let currentCategory = "all";
    const lightbox = document.getElementById("lightbox");
    const lightboxImg = document.getElementById("lightbox-img");

    function openLightbox(index, category) {
      currentCategory = category;
      const filtered = category === "all" ? eventsData : eventsData.filter(e => e.category === category);
      currentIndex = index;
      lightboxImg.src = filtered[index].img;
      lightbox.style.display = "flex";
    }

    function closeLightbox() {
      lightbox.style.display = "none";
    }

    function nextImage() {
      const filtered = currentCategory === "all" ? eventsData : eventsData.filter(e => e.category === currentCategory);
      currentIndex = (currentIndex + 1) % filtered.length;
      lightboxImg.src = filtered[currentIndex].img;
    }

    function prevImage() {
      const filtered = currentCategory === "all" ? eventsData : eventsData.filter(e => e.category === currentCategory);
      currentIndex = (currentIndex - 1 + filtered.length) % filtered.length;
      lightboxImg.src = filtered[currentIndex].img;
    }

    // Initialize
    renderEvents();
  