window.TourismeAuth={isAuthenticated:()=>Boolean(window.APP_CONFIG?.isAuthenticated),loginUrl:()=>window.APP_CONFIG?.loginUrl||'/connexion',logoutUrl:'/deconnexion'};
