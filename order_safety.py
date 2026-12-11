import secrets

def new_order_token():
    return secrets.token_hex(20)

def valid_stock(name, branch, price, grams, pid):
    return (isinstance(name,str) and 0<len(name.strip())<=120 and branch in (1,2)
            and type(pid) is int and 0<pid<=2**63-1
            and type(price) is int and 1<=price<=100_000_000
            and type(grams) is int and 0<=grams<=1_000_000_000)

def valid_cart_quantity(grams):
    return type(grams) is int and 0<grams<=1_000_000 and grams%125==0
