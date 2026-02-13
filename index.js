fetch('https://rdocs.zzz.com.ua/api/people_get.php')

    .then(response => response.json())
    .then(data => {

        const classes = {};
        
        data.forEach(student => {
            const className = student.class || 'Без групи';

            if (!classes[className]) {
                classes[className] = [];
            }

            classes[className].push(student);
        });

        const container = document.getElementById('classes-container');
        container.innerHTML = '';

        Object.keys(classes).forEach(className => {
            const classLink = document.createElement('a');
            classLink.href = `class.html?class=${encodeURIComponent(className)}`;
            classLink.textContent = className;
            classLink.className = 'class-link';
            container.appendChild(classLink);
        });

        if (Object.keys(classes).length === 0) {
            container.innerHTML = 'Поки немає даних у базі';
        }
    })
    .catch(error => {
        console.error('Помилка:', error);
        document.getElementById('classes-container').innerHTML = 'Помилка підключення до бази';
    });
