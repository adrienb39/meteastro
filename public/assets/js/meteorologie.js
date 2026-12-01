(() => {
    const selectMenu = document.querySelector("#products");
    const category = document.querySelector(".right h2");
    const container = document.querySelector(".product-wrapper");

    if (!selectMenu || !category || !container) {
        return;
    }

    selectMenu.addEventListener("change", function () {
        const categoryName = this.value;
        category.innerHTML = this[this.selectedIndex].text;

        const http = new XMLHttpRequest();
        http.onreadystatechange = function () {
            if (this.readyState === 4 && this.status === 200) {
                const response = JSON.parse(this.responseText);
                let out = "";
                for (const item of response) {
                    out += `
                        <div class="product">
                            <div class="left"></div>
                            <div class="right">
                                <p class="title">${item.title_contenu}</p>
                                <p class="description">${item.contenu}</p>
                            </div>
                        </div>
                    `;
                }
                container.innerHTML = out;
            }
        };
        http.open("POST", "script.php", true);
        http.setRequestHeader("content-type", "application/x-www-form-urlencoded");
        http.send("category=" + categoryName);
    });
})();
